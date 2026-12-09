<?php

namespace Tests\Feature;

use App\Models\MailDelivery;
use App\Services\RuheeMailerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class MailerTest extends TestCase
{
    use RefreshDatabase;

    public function test_mailer_page_renders_light_theme_composer_form(): void
    {
        $response = $this->get('/mailer');

        $response->assertOk();
        $response->assertSee('Compose Email');
        $response->assertSee('id="from_email"', false);
        $response->assertSee('id="mail_password"', false);
        $response->assertSee('id="to-badge-panel"', false);
        $response->assertSee('id="cc-badge-panel"', false);
        $response->assertSee('maxlength="200"', false);
        $response->assertSee('rows="8"', false);
        $response->assertSee('id="send-mail-btn"', false);
        $response->assertSee('id="reset-mail-btn"', false);
    }

    public function test_validation_rejects_more_than_10_recipients_and_long_subject_and_images(): void
    {
        $elevenRecipients = array_map(
            static fn (int $i): string => "user{$i}@example.com",
            range(1, 11)
        );

        $response = $this->postJson('/mailer/send', [
            'from_email' => 'info@ruhee.work',
            'mail_password' => 'secret',
            'to_emails' => $elevenRecipients,
            'cc_emails' => $elevenRecipients,
            'subject' => str_repeat('a', 201),
            'content' => '<p>Hello <img src="data:image/png;base64,abc" /></p>',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['to_emails', 'cc_emails', 'subject', 'content']);
    }

    public function test_non_ruhee_sender_domain_fails_and_logs_error_in_database(): void
    {
        $response = $this->postJson('/mailer/send', [
            'from_email' => 'user@otherdomain.com',
            'mail_password' => 'secret123',
            'to_emails' => ['recipient@example.com'],
            'cc_emails' => [],
            'subject' => 'Test Subject',
            'content' => '<p>Hello world</p>',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => MailDelivery::STATUS_FAILED,
            ]);

        $this->assertDatabaseHas('mail_deliveries', [
            'from_email' => 'user@otherdomain.com',
            'subject' => 'Test Subject',
            'status' => MailDelivery::STATUS_FAILED,
            'error_code' => 'INVALID_SENDER_DOMAIN',
        ]);
    }

    public function test_authentication_failure_stops_immediately_returns_401_and_records_cause(): void
    {
        $attempts = new class
        {
            public int $count = 0;
        };

        $failingTransport = new class($attempts) implements TransportInterface
        {
            public function __construct(private readonly object $attempts) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $this->attempts->count++;
                throw new TransportException('Failed to authenticate on SMTP server with username "info@ruhee.work" using the following authenticators: "LOGIN", "PLAIN". Authenticator "LOGIN" returned "Expected response code "235" but got code "535", with message "535 Incorrect authentication data".".');
            }

            public function __toString(): string
            {
                return 'fake-failing-smtp';
            }
        };

        $this->app->bind(RuheeMailerService::class, fn () => new class($failingTransport) extends RuheeMailerService
        {
            public function __construct(private readonly TransportInterface $fakeTransport) {}

            protected function createTransport(
                string $host,
                int $port,
                string $encryption,
                string $username,
                string $password,
                string $localDomain
            ): TransportInterface {
                return $this->fakeTransport;
            }
        });

        $response = $this->postJson('/mailer/send', [
            'from_email' => 'info@ruhee.work',
            'mail_password' => 'wrong-password',
            'to_emails' => ['client1@example.com', 'client2@example.com'],
            'cc_emails' => ['copy@example.com'],
            'subject' => 'Auth Test',
            'content' => '<p>Hello <strong>World</strong></p>',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'status' => MailDelivery::STATUS_FAILED,
                'sent_count' => 0,
            ]);

        // Must stop immediately on auth failure without trying subsequent recipients or fallback ports
        $this->assertSame(1, $attempts->count);

        $delivery = MailDelivery::first();
        $this->assertNotNull($delivery);
        $this->assertSame(MailDelivery::STATUS_FAILED, $delivery->status);
        $this->assertStringContainsString('535 Incorrect authentication data', (string) $delivery->error_message);
        $this->assertSame(['client1@example.com', 'client2@example.com'], $delivery->to_emails);
        $this->assertSame(['copy@example.com'], $delivery->cc_emails);
        $this->assertStringContainsString('<strong>World</strong>', $delivery->content_html);
    }

    public function test_multiple_to_recipients_receive_isolated_one_by_one_emails_with_cc_and_unique_message_ids(): void
    {
        $captured = new class
        {
            /** @var list<array{email: Email, envelope: Envelope}> */
            public array $sent = [];
            public ?string $host = null;
            public ?int $port = null;
            public ?string $username = null;
            public int $transportCreations = 0;
        };

        $successTransport = new class($captured) implements TransportInterface
        {
            public function __construct(private readonly object $captured) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $env = $envelope ?? Envelope::create($message);
                if ($message instanceof Email) {
                    $this->captured->sent[] = [
                        'email' => $message,
                        'envelope' => $env,
                    ];
                }

                return new SentMessage($message, $env);
            }

            public function __toString(): string
            {
                return 'fake-success-smtp';
            }
        };

        $this->app->bind(RuheeMailerService::class, fn () => new class($successTransport, $captured) extends RuheeMailerService
        {
            public function __construct(
                private readonly TransportInterface $fakeTransport,
                private readonly object $captured
            ) {}

            protected function createTransport(
                string $host,
                int $port,
                string $encryption,
                string $username,
                string $password,
                string $localDomain
            ): TransportInterface {
                $this->captured->transportCreations++;
                $this->captured->host = $host;
                $this->captured->port = $port;
                $this->captured->username = $username;

                return $this->fakeTransport;
            }
        });

        $response = $this->postJson('/mailer/send', [
            'from_email' => 'ruhee@ruhee.work',
            'mail_password' => 'correct-password',
            'to_emails' => ['alice@example.com', 'bob@example.com', 'charlie@example.com'],
            'cc_emails' => ['cc@example.com', 'bob@example.com'],
            'subject' => 'Project Update',
            'content' => '<p>Hi team,</p><p>Here is the <strong>weekly update</strong>.</p>',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => MailDelivery::STATUS_SENT,
                'sent_count' => 3,
                'failed_count' => 0,
            ]);

        // Reuses single authenticated SMTP connection for all 3 isolated emails
        $this->assertSame(1, $captured->transportCreations);
        $this->assertSame('mail.ruhee.work', $captured->host);
        $this->assertSame(465, $captured->port);
        $this->assertSame('ruhee@ruhee.work', $captured->username);
        $this->assertCount(3, $captured->sent);

        $expectedOrder = ['alice@example.com', 'bob@example.com', 'charlie@example.com'];
        $messageIds = [];

        foreach ($captured->sent as $i => $item) {
            $email = $item['email'];
            $envelope = $item['envelope'];
            $expectedTo = $expectedOrder[$i];

            // Each email has ONLY 1 "To" address so other "To" recipients are completely hidden
            $toAddresses = array_map(static fn ($a) => $a->getAddress(), $email->getTo());
            $this->assertSame([$expectedTo], $toAddresses);

            // CC list excludes the current "To" recipient (e.g., bob@example.com is not duplicated in CC on Bob's email)
            $ccAddresses = array_map(static fn ($a) => $a->getAddress(), $email->getCc());
            if ($expectedTo === 'bob@example.com') {
                $this->assertSame(['cc@example.com'], $ccAddresses);
            } else {
                $this->assertSame(['cc@example.com', 'bob@example.com'], $ccAddresses);
            }

            // Envelope matches exact To + effective CC (no other To recipients, no duplicates)
            $envelopeRcpts = array_map(static fn ($a) => $a->getAddress(), $envelope->getRecipients());
            $this->assertSame(array_merge([$expectedTo], $ccAddresses), $envelopeRcpts);
            $this->assertSame('ruhee@ruhee.work', $envelope->getSender()->getAddress());

            // Clean RFC 5322 headers without redundant Sender / client Return-Path / spammy X-Priority
            $this->assertSame('ruhee@ruhee.work', $email->getFrom()[0]->getAddress());
            $this->assertSame('ruhee@ruhee.work', $email->getReplyTo()[0]->getAddress());
            $this->assertNull($email->getSender());
            $this->assertNull($email->getReturnPath());
            $this->assertFalse($email->getHeaders()->has('X-Priority'));
            $this->assertFalse($email->getHeaders()->has('X-Mailer'));
            $this->assertTrue($email->getHeaders()->has('Message-ID'));

            $mid = $email->getHeaders()->get('Message-ID')->getBodyAsString();
            $this->assertStringContainsString('@ruhee.work', $mid);
            $messageIds[] = $mid;

            $this->assertNotEmpty($email->getTextBody());
            $this->assertStringContainsString('weekly update', (string) $email->getHtmlBody());
        }

        // Every email has a distinct Message-ID
        $this->assertCount(3, array_unique($messageIds));

        // 3 separate delivery records stored in SQLite (1 per To recipient)
        $deliveries = MailDelivery::orderBy('id')->get();
        $this->assertCount(3, $deliveries);
        $this->assertSame(['alice@example.com'], $deliveries[0]->to_emails);
        $this->assertSame(['bob@example.com'], $deliveries[1]->to_emails);
        $this->assertSame(['charlie@example.com'], $deliveries[2]->to_emails);

        foreach ($deliveries as $delivery) {
            $this->assertSame(MailDelivery::STATUS_SENT, $delivery->status);
            $this->assertNotNull($delivery->sent_at);
            $this->assertNull($delivery->error_message);
            $this->assertStringContainsString('<strong>weekly update</strong>', $delivery->content_html);
        }
    }

    public function test_partial_recipient_failure_still_delivers_other_recipients_and_logs_both_statuses(): void
    {
        $partialTransport = new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $env = $envelope ?? Envelope::create($message);
                $primaryTo = $env->getRecipients()[0]->getAddress();

                if ($primaryTo === 'bad@example.com') {
                    throw new TransportException('Expected response code "250" but got code "550", with message "550 5.1.1 User unknown".');
                }

                return new SentMessage($message, $env);
            }

            public function __toString(): string
            {
                return 'fake-partial-smtp';
            }
        };

        $this->app->bind(RuheeMailerService::class, fn () => new class($partialTransport) extends RuheeMailerService
        {
            public function __construct(private readonly TransportInterface $fakeTransport) {}

            protected function createTransport(
                string $host,
                int $port,
                string $encryption,
                string $username,
                string $password,
                string $localDomain
            ): TransportInterface {
                return $this->fakeTransport;
            }
        });

        $response = $this->postJson('/mailer/send', [
            'from_email' => 'ruhee@ruhee.work',
            'mail_password' => 'correct-password',
            'to_emails' => ['good1@example.com', 'bad@example.com', 'good2@example.com'],
            'cc_emails' => [],
            'subject' => 'Partial Test',
            'content' => '<p>Hello</p>',
        ]);

        $response->assertStatus(500)
            ->assertJson([
                'success' => false,
                'status' => 'partial',
                'sent_count' => 2,
                'failed_count' => 1,
            ]);

        $deliveries = MailDelivery::orderBy('id')->get();
        $this->assertCount(3, $deliveries);
        $this->assertSame(MailDelivery::STATUS_SENT, $deliveries[0]->status);
        $this->assertSame(MailDelivery::STATUS_FAILED, $deliveries[1]->status);
        $this->assertStringContainsString('550 5.1.1 User unknown', (string) $deliveries[1]->error_message);
        $this->assertSame(MailDelivery::STATUS_SENT, $deliveries[2]->status);
    }
}
