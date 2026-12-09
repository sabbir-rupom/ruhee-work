<?php

namespace App\Services;

use App\Models\MailDelivery;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class RuheeMailerService
{
    /**
     * Validate sender credentials against mail.ruhee.work, send one isolated email
     * per "To" recipient (so recipients cannot see other "To" recipients) alongside
     * any CC recipients, and persist each delivery record in SQLite.
     *
     * @param  array{
     *     from_email: string,
     *     mail_password: string,
     *     to_emails: list<string>,
     *     cc_emails: list<string>,
     *     subject: string,
     *     content: string,
     *     ip_address?: string|null,
     *     user_agent?: string|null
     * }  $payload
     * @return array{
     *     success: bool,
     *     status_code: int,
     *     status: string,
     *     message: string,
     *     sent_count: int,
     *     failed_count: int,
     *     delivery: MailDelivery,
     *     deliveries: list<MailDelivery>
     * }
     */
    public function send(array $payload): array
    {
        $fromEmail = strtolower(trim($payload['from_email']));
        $password = (string) $payload['mail_password'];
        $toEmails = array_values(array_unique(array_map(static fn (string $e): string => strtolower(trim($e)), $payload['to_emails'])));
        $ccEmails = array_values(array_unique(array_map(static fn (string $e): string => strtolower(trim($e)), $payload['cc_emails'] ?? [])));
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $payload['subject']) ?? '');
        $sanitizedHtml = $this->sanitizeHtml($payload['content']);
        $plainText = $this->htmlToPlainText($sanitizedHtml);
        $fromName = $this->deriveSenderName($fromEmail);

        $host = (string) config('ruhee_mail.host', 'mail.ruhee.work');
        $allowedDomain = strtolower((string) config('ruhee_mail.domain', 'ruhee.work'));
        $enforceDomain = (bool) config('ruhee_mail.enforce_domain', true);
        $localDomain = (string) config('ruhee_mail.local_domain', $allowedDomain);

        $primaryPort = (int) config('ruhee_mail.smtp.primary.port', 465);
        $primaryEncryption = strtolower((string) config('ruhee_mail.smtp.primary.encryption', 'ssl'));
        $fallbackPort = (int) config('ruhee_mail.smtp.fallback.port', 587);
        $fallbackEncryption = strtolower((string) config('ruhee_mail.smtp.fallback.encryption', 'tls'));

        $messageIdDomain = str_contains($fromEmail, '@')
            ? (substr(strrchr($fromEmail, '@') ?: '', 1) ?: $allowedDomain)
            : $allowedDomain;

        $baseRecord = [
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'subject' => Str::limit($subject, 200, ''),
            'content_html' => $sanitizedHtml,
            'content_text' => $plainText,
            'smtp_host' => $host,
            'smtp_port' => $primaryPort,
            'smtp_encryption' => $primaryEncryption,
            'ip_address' => $payload['ip_address'] ?? null,
            'user_agent' => $payload['user_agent'] ?? null,
        ];

        // 1. Validate that From email belongs to ruhee.work mail server domain
        if ($enforceDomain && ! str_ends_with($fromEmail, '@'.$allowedDomain)) {
            $reason = "Sender email must belong to the @{$allowedDomain} mail server domain.";

            $delivery = MailDelivery::create(array_merge($baseRecord, [
                'message_id' => null,
                'to_emails' => $toEmails,
                'cc_emails' => $ccEmails,
                'recipient_count' => count($toEmails) + count($ccEmails),
                'status' => MailDelivery::STATUS_FAILED,
                'error_message' => $reason,
                'error_code' => 'INVALID_SENDER_DOMAIN',
            ]));

            return [
                'success' => false,
                'status_code' => 422,
                'status' => MailDelivery::STATUS_FAILED,
                'message' => $reason,
                'sent_count' => 0,
                'failed_count' => count($toEmails),
                'delivery' => $delivery,
                'deliveries' => [$delivery],
            ];
        }

        // 2. Render clean HTML wrapper once
        $wrappedHtml = view('emails.wrapper', [
            'subject' => $subject,
            'bodyHtml' => $sanitizedHtml,
        ])->render();

        // 3. Configure SMTP attempts (primary SSL/TLS 465, fallback STARTTLS 587 on connection failure only)
        $attempts = [
            ['port' => $primaryPort, 'encryption' => $primaryEncryption],
        ];

        if ($fallbackPort > 0 && $fallbackPort !== $primaryPort) {
            $attempts[] = ['port' => $fallbackPort, 'encryption' => $fallbackEncryption];
        }

        $activeTransport = null;
        $activeMailer = null;
        $usedPort = $primaryPort;
        $usedEncryption = $primaryEncryption;

        /** @var list<MailDelivery> $deliveries */
        $deliveries = [];
        $sentCount = 0;
        $failedRecipients = [];
        $fatalException = null;
        $isAuthFailure = false;

        try {
            // 4. Send 1 individual email per "To" recipient (isolated To header + CC list)
            foreach ($toEmails as $recipientIndex => $recipient) {
                $effectiveCc = array_values(array_filter(
                    $ccEmails,
                    static fn (string $cc): bool => $cc !== $recipient
                ));

                $messageId = $this->generateMessageId($messageIdDomain, $recipientIndex);

                $email = $this->buildEmail(
                    fromEmail: $fromEmail,
                    fromName: $fromName,
                    toEmail: $recipient,
                    ccEmails: $effectiveCc,
                    subject: $subject,
                    wrappedHtml: $wrappedHtml,
                    plainText: $plainText,
                    messageId: $messageId,
                );

                $envelopeRecipients = [new Address($recipient)];
                foreach ($effectiveCc as $cc) {
                    $envelopeRecipients[] = new Address($cc);
                }
                $envelope = new Envelope(new Address($fromEmail), $envelopeRecipients);

                // First recipient establishes & authenticates the SMTP connection (with fallback on connection failure)
                if ($activeMailer === null) {
                    $sentThisRecipient = false;
                    $attemptException = null;

                    foreach ($attempts as $attemptIndex => $attempt) {
                        $usedPort = $attempt['port'];
                        $usedEncryption = $attempt['encryption'];

                        $candidateTransport = $this->createTransport(
                            host: $host,
                            port: $usedPort,
                            encryption: $usedEncryption,
                            username: $fromEmail,
                            password: $password,
                            localDomain: $localDomain,
                        );
                        $candidateMailer = new Mailer($candidateTransport);

                        try {
                            $candidateMailer->send($email, $envelope);

                            $activeTransport = $candidateTransport;
                            $activeMailer = $candidateMailer;
                            $sentThisRecipient = true;
                            break;
                        } catch (Throwable $e) {
                            $attemptException = $e;
                            $this->stopTransport($candidateTransport);

                            if ($this->isAuthenticationError($e)) {
                                $isAuthFailure = true;
                                break;
                            }

                            // Only fall back to port 587 if port 465 failed due to a connection/network issue
                            if (! $this->isConnectionError($e) || $attemptIndex === count($attempts) - 1) {
                                break;
                            }
                        }
                    }

                    if ($sentThisRecipient) {
                        $sentCount++;
                        $deliveries[] = MailDelivery::create(array_merge($baseRecord, [
                            'message_id' => "<{$messageId}>",
                            'to_emails' => [$recipient],
                            'cc_emails' => $effectiveCc,
                            'recipient_count' => 1 + count($effectiveCc),
                            'status' => MailDelivery::STATUS_SENT,
                            'smtp_port' => $usedPort,
                            'smtp_encryption' => $usedEncryption,
                            'sent_at' => now(),
                        ]));

                        continue;
                    }

                    // If auth or connection failed completely, abort remaining recipients and record the error
                    if ($isAuthFailure || $this->isConnectionError($attemptException)) {
                        $fatalException = $attemptException;
                        $rawCause = $attemptException ? trim($attemptException->getMessage()) : 'Unknown mail transport error.';
                        $errorCode = $this->extractErrorCode($attemptException);

                        Log::warning('RuheeMailerService send failure', [
                            'from_email' => $fromEmail,
                            'to_emails' => $toEmails,
                            'smtp_host' => $host,
                            'smtp_port' => $usedPort,
                            'error_code' => $errorCode,
                            'cause' => $rawCause,
                        ]);

                        $deliveries[] = MailDelivery::create(array_merge($baseRecord, [
                            'message_id' => "<{$messageId}>",
                            'to_emails' => $toEmails,
                            'cc_emails' => $ccEmails,
                            'recipient_count' => count($toEmails) + count($ccEmails),
                            'status' => MailDelivery::STATUS_FAILED,
                            'smtp_port' => $usedPort,
                            'smtp_encryption' => $usedEncryption,
                            'error_message' => $rawCause,
                            'error_code' => $errorCode,
                        ]));

                        break;
                    }

                    // Recipient-specific SMTP error on the first recipient: log and continue to remaining recipients
                    $rawCause = $attemptException ? trim($attemptException->getMessage()) : 'Failed to deliver to recipient.';
                    $errorCode = $this->extractErrorCode($attemptException);

                    Log::warning('RuheeMailerService recipient failure', [
                        'from_email' => $fromEmail,
                        'recipient' => $recipient,
                        'smtp_host' => $host,
                        'smtp_port' => $usedPort,
                        'error_code' => $errorCode,
                        'cause' => $rawCause,
                    ]);

                    $failedRecipients[] = ['email' => $recipient, 'error' => $rawCause];
                    $deliveries[] = MailDelivery::create(array_merge($baseRecord, [
                        'message_id' => "<{$messageId}>",
                        'to_emails' => [$recipient],
                        'cc_emails' => $effectiveCc,
                        'recipient_count' => 1 + count($effectiveCc),
                        'status' => MailDelivery::STATUS_FAILED,
                        'smtp_port' => $usedPort,
                        'smtp_encryption' => $usedEncryption,
                        'error_message' => $rawCause,
                        'error_code' => $errorCode,
                    ]));

                    continue;
                }

                // Subsequent recipients reuse the already-authenticated SMTP session
                try {
                    $activeMailer->send($email, $envelope);

                    $sentCount++;
                    $deliveries[] = MailDelivery::create(array_merge($baseRecord, [
                        'message_id' => "<{$messageId}>",
                        'to_emails' => [$recipient],
                        'cc_emails' => $effectiveCc,
                        'recipient_count' => 1 + count($effectiveCc),
                        'status' => MailDelivery::STATUS_SENT,
                        'smtp_port' => $usedPort,
                        'smtp_encryption' => $usedEncryption,
                        'sent_at' => now(),
                    ]));
                } catch (Throwable $e) {
                    $rawCause = trim($e->getMessage());
                    $errorCode = $this->extractErrorCode($e);

                    Log::warning('RuheeMailerService recipient failure', [
                        'from_email' => $fromEmail,
                        'recipient' => $recipient,
                        'smtp_host' => $host,
                        'smtp_port' => $usedPort,
                        'error_code' => $errorCode,
                        'cause' => $rawCause,
                    ]);

                    $failedRecipients[] = ['email' => $recipient, 'error' => $rawCause];
                    $deliveries[] = MailDelivery::create(array_merge($baseRecord, [
                        'message_id' => "<{$messageId}>",
                        'to_emails' => [$recipient],
                        'cc_emails' => $effectiveCc,
                        'recipient_count' => 1 + count($effectiveCc),
                        'status' => MailDelivery::STATUS_FAILED,
                        'smtp_port' => $usedPort,
                        'smtp_encryption' => $usedEncryption,
                        'error_message' => $rawCause,
                        'error_code' => $errorCode,
                    ]));
                }
            }
        } finally {
            $this->stopTransport($activeTransport);
        }

        $firstDelivery = $deliveries[0];

        if ($fatalException !== null) {
            return [
                'success' => false,
                'status_code' => $isAuthFailure ? 401 : 500,
                'status' => MailDelivery::STATUS_FAILED,
                'message' => $this->formatUserFriendlyError($fatalException, $host),
                'sent_count' => $sentCount,
                'failed_count' => count($toEmails) - $sentCount,
                'delivery' => $firstDelivery,
                'deliveries' => $deliveries,
            ];
        }

        $failedCount = count($failedRecipients);

        if ($failedCount === 0) {
            $ccSuffix = count($ccEmails) > 0 ? ' (with '.count($ccEmails).' CC)' : '';
            $message = $sentCount === 1
                ? "Email sent successfully to 1 recipient{$ccSuffix}."
                : "{$sentCount} individual emails sent successfully (1 per recipient){$ccSuffix}.";

            return [
                'success' => true,
                'status_code' => 200,
                'status' => MailDelivery::STATUS_SENT,
                'message' => $message,
                'sent_count' => $sentCount,
                'failed_count' => 0,
                'delivery' => $firstDelivery,
                'deliveries' => $deliveries,
            ];
        }

        $failedList = implode(', ', array_column($failedRecipients, 'email'));
        $firstError = Str::limit($failedRecipients[0]['error'], 160);
        $message = $sentCount > 0
            ? "Sent {$sentCount} of ".count($toEmails)." emails. Failed for: {$failedList} ({$firstError})."
            : "Failed to send email to {$failedList}: {$firstError}";

        return [
            'success' => false,
            'status_code' => 500,
            'status' => $sentCount > 0 ? 'partial' : MailDelivery::STATUS_FAILED,
            'message' => $message,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'delivery' => $firstDelivery,
            'deliveries' => $deliveries,
        ];
    }

    /**
     * Create an authenticated Symfony EsmtpTransport for mail.ruhee.work.
     */
    protected function createTransport(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $localDomain
    ): TransportInterface {
        $useImplicitTls = in_array($encryption, ['ssl', 'smtps'], true) || $port === 465;

        $transport = new EsmtpTransport($host, $port, $useImplicitTls);
        $transport->setUsername($username);
        $transport->setPassword($password);
        $transport->setLocalDomain($localDomain);

        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setTimeout((float) config('ruhee_mail.timeout', 20));
        }

        return $transport;
    }

    /**
     * Gracefully close an active SMTP transport connection.
     */
    protected function stopTransport(?TransportInterface $transport): void
    {
        if ($transport instanceof EsmtpTransport) {
            try {
                $transport->stop();
            } catch (Throwable) {
                // Ignore disconnect errors during cleanup
            }
        }
    }

    /**
     * Build an RFC 5322 compliant Email for a single "To" recipient + optional CC recipients.
     *
     * @param  list<string>  $ccEmails
     */
    protected function buildEmail(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        array $ccEmails,
        string $subject,
        string $wrappedHtml,
        string $plainText,
        string $messageId
    ): Email {
        $fromAddress = new Address($fromEmail, $fromName);

        $email = (new Email())
            ->from($fromAddress)
            ->replyTo($fromAddress)
            ->date(new DateTimeImmutable())
            ->subject($subject)
            ->to($toEmail)
            ->html($wrappedHtml, 'utf-8')
            ->text($plainText, 'utf-8');

        foreach ($ccEmails as $cc) {
            $email->addCc($cc);
        }

        $email->getHeaders()->addIdHeader('Message-ID', $messageId);

        return $email;
    }

    /**
     * Generate a unique RFC 5322 Message-ID per individual email.
     */
    protected function generateMessageId(string $domain, int $index): string
    {
        return sprintf('%s.%d.%d@%s', bin2hex(random_bytes(12)), time(), $index, $domain);
    }

    /**
     * Sanitize rich text HTML content while stripping scripts, images, and unsafe attributes.
     */
    public function sanitizeHtml(string $html): string
    {
        // Remove dangerous or disallowed blocks completely
        $clean = preg_replace(
            '#<\s*(script|style|iframe|object|embed|form|svg|canvas|video|audio|picture)[^>]*>.*?<\s*/\s*\1\s*>#is',
            '',
            $html
        ) ?? $html;

        // Strip standalone img/source/input/button tags
        $clean = preg_replace('#<\s*/?\s*(img|source|input|button|textarea|select|meta|link|base)[^>]*>#is', '', $clean) ?? $clean;

        // Allow only safe email formatting HTML tags
        $allowedTags = '<p><br><strong><b><em><i><u><s><strike><sub><sup><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><pre><code><a><span><div><hr><table><thead><tbody><tfoot><tr><th><td>';
        $clean = strip_tags($clean, $allowedTags);

        // Strip inline JS event handlers (onclick, onload, onerror, etc.)
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;

        // Neutralize javascript:, vbscript:, and data: protocols in href/src
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data)\s*:[^"\']*\2/i', '$1="#"', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Convert HTML content to a clean plain-text email alternative for multipart/alternative delivery.
     */
    public function htmlToPlainText(string $html): string
    {
        $text = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\s*\/(p|div|h[1-6]|blockquote|tr|pre)\s*>/i', "\n\n", $text) ?? $text;
        $text = preg_replace('/<\s*li[^>]*>/i', ' - ', $text) ?? $text;
        $text = preg_replace('/<\s*\/li\s*>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\s*hr\s*\/?\s*>/i', "\n---\n", $text) ?? $text;
        $text = preg_replace_callback(
            '/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is',
            static function (array $matches): string {
                $url = trim($matches[1]);
                $label = trim(strip_tags($matches[2]));

                if ($label === '' || $label === $url || $url === '#') {
                    return $label !== '' ? $label : $url;
                }

                return "{$label} ({$url})";
            },
            $text
        ) ?? $text;

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Derive a clean sender display name from the email local-part.
     */
    protected function deriveSenderName(string $email): string
    {
        $localPart = strstr($email, '@', true) ?: 'Ruhee.work';
        $formatted = preg_replace('/[._\-+]+/', ' ', $localPart) ?? $localPart;
        $formatted = trim($formatted);

        return $formatted !== '' ? Str::title($formatted) : 'Ruhee.work';
    }

    /**
     * Detect SMTP authentication errors (535 / 534 / 530 / auth failure).
     */
    protected function isAuthenticationError(?Throwable $e): bool
    {
        if (! $e) {
            return false;
        }

        $msg = strtolower($e->getMessage());

        return str_contains($msg, 'failed to authenticate')
            || str_contains($msg, 'authentication failed')
            || str_contains($msg, 'incorrect authentication data')
            || str_contains($msg, '535')
            || str_contains($msg, '534')
            || str_contains($msg, '530')
            || str_contains($msg, 'username and password not accepted');
    }

    /**
     * Detect socket / network / connection-level SMTP errors eligible for port fallback.
     */
    protected function isConnectionError(?Throwable $e): bool
    {
        if (! $e) {
            return false;
        }

        $msg = strtolower($e->getMessage());

        return str_contains($msg, 'connection could not be established')
            || str_contains($msg, 'timed out')
            || str_contains($msg, 'getaddrinfo')
            || str_contains($msg, 'connection refused')
            || str_contains($msg, 'unable to connect')
            || str_contains($msg, 'stream_socket_client');
    }

    /**
     * Extract an error code string from the exception.
     */
    protected function extractErrorCode(?Throwable $e): ?string
    {
        if (! $e) {
            return null;
        }

        if ($e->getCode()) {
            return (string) $e->getCode();
        }

        if (preg_match('/\b(4\d{2}|5\d{2})\b/', $e->getMessage(), $matches)) {
            return 'SMTP_'.$matches[1];
        }

        if ($e instanceof TransportExceptionInterface) {
            return 'SMTP_TRANSPORT_ERROR';
        }

        return class_basename($e);
    }

    /**
     * Build a clear user-facing error message without leaking sensitive credentials.
     */
    protected function formatUserFriendlyError(?Throwable $e, string $host): string
    {
        if (! $e) {
            return 'Unable to send the email. Please try again.';
        }

        if ($this->isAuthenticationError($e)) {
            return "Authentication failed on {$host}. Please verify your From email address exists and your password is correct.";
        }

        if ($this->isConnectionError($e)) {
            return "Could not connect to mail server ({$host}). Please check server connectivity and try again.";
        }

        return 'Failed to send email: '.Str::limit(trim($e->getMessage()), 220);
    }
}
