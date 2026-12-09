<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMailRequest;
use App\Models\MailDelivery;
use App\Services\RuheeMailerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class MailerController extends Controller
{
    public function __construct(
        protected RuheeMailerService $mailerService
    ) {}

    /**
     * Display the light-themed Mailer compose page.
     */
    public function index(): View
    {
        return view('pages.mailer', [
            'mailHost' => config('ruhee_mail.host', 'mail.ruhee.work'),
            'mailDomain' => config('ruhee_mail.domain', 'ruhee.work'),
            'maxTo' => (int) config('ruhee_mail.limits.max_to_recipients', 10),
            'maxCc' => (int) config('ruhee_mail.limits.max_cc_recipients', 10),
            'maxSubject' => (int) config('ruhee_mail.limits.max_subject_length', 200),
        ]);
    }

    /**
     * Process AJAX mail submission, authenticate with mail.ruhee.work, send individual emails per To recipient, and record results in SQLite.
     */
    public function send(SendMailRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->mailerService->send([
            'from_email' => $validated['from_email'],
            'mail_password' => $validated['mail_password'],
            'to_emails' => $validated['to_emails'],
            'cc_emails' => $validated['cc_emails'] ?? [],
            'subject' => $validated['subject'],
            'content' => $validated['content'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'delivery_id' => $result['delivery']->id,
            'delivery_ids' => array_map(static fn (MailDelivery $d): int => $d->id, $result['deliveries']),
            'sent_count' => $result['sent_count'],
            'failed_count' => $result['failed_count'],
            'status' => $result['status'],
            'message_id' => $result['delivery']->message_id,
        ], $result['status_code']);
    }
}
