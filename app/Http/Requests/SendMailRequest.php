<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SendMailRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize email lists and trim fields prior to validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'from_email' => is_string($this->input('from_email'))
                ? strtolower(trim($this->input('from_email')))
                : $this->input('from_email'),
            'to_emails' => $this->normalizeEmailList($this->input('to_emails')),
            'cc_emails' => $this->normalizeEmailList($this->input('cc_emails')),
            'subject' => is_string($this->input('subject'))
                ? trim(preg_replace('/[\r\n]+/', ' ', $this->input('subject')) ?? '')
                : $this->input('subject'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxTo = (int) config('ruhee_mail.limits.max_to_recipients', 10);
        $maxCc = (int) config('ruhee_mail.limits.max_cc_recipients', 10);
        $maxSubject = (int) config('ruhee_mail.limits.max_subject_length', 200);

        return [
            'from_email' => ['required', 'string', 'email:rfc', 'max:255'],
            'mail_password' => ['required', 'string', 'min:1', 'max:255'],
            'to_emails' => ['required', 'array', 'min:1', "max:{$maxTo}"],
            'to_emails.*' => ['required', 'string', 'email:rfc', 'max:255', 'distinct:ignore_case'],
            'cc_emails' => ['nullable', 'array', "max:{$maxCc}"],
            'cc_emails.*' => ['required', 'string', 'email:rfc', 'max:255', 'distinct:ignore_case'],
            'subject' => ['required', 'string', "max:{$maxSubject}"],
            'content' => ['required', 'string', 'max:200000'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_email.required' => 'Sender (From) email address is required.',
            'from_email.email' => 'Please enter a valid Sender (From) email address.',
            'mail_password.required' => 'Sender email password is required to authenticate with mail.ruhee.work.',
            'to_emails.required' => 'Please add at least one recipient email in the To field.',
            'to_emails.min' => 'Please add at least one recipient email in the To field.',
            'to_emails.max' => 'You can add at most 10 recipients in the To field.',
            'to_emails.*.email' => 'One or more To recipient email addresses are invalid.',
            'to_emails.*.distinct' => 'Duplicate email addresses are not allowed in the To field.',
            'cc_emails.max' => 'You can add at most 10 recipients in the CC field.',
            'cc_emails.*.email' => 'One or more CC email addresses are invalid.',
            'cc_emails.*.distinct' => 'Duplicate email addresses are not allowed in the CC field.',
            'subject.required' => 'Subject is required.',
            'subject.max' => 'Subject must not exceed 200 characters.',
            'content.required' => 'Mail content cannot be empty.',
        ];
    }

    /**
     * Additional content validations (non-empty text & disallowing image attachments/tags).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $content = (string) $this->input('content', '');

            if ($content === '') {
                return;
            }

            if (preg_match('/<\s*(img|picture|source)\b/i', $content) || preg_match('/data\s*:\s*image\//i', $content)) {
                $validator->errors()->add('content', 'Image files and embedded images are not allowed in mail content.');
            }

            $plain = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $plain = preg_replace('/[\x{00A0}\s]+/u', '', $plain) ?? '';

            if ($plain === '') {
                $validator->errors()->add('content', 'Mail content cannot be empty.');
            }
        });
    }

    /**
     * Normalize array or delimited string of emails into clean lowercase list.
     *
     * @return list<string>
     */
    private function normalizeEmailList(mixed $input): array
    {
        if (is_string($input)) {
            $items = preg_split('/[\s,]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } elseif (is_array($input)) {
            $items = $input;
        } else {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }
            $email = strtolower(trim($item));
            if ($email !== '') {
                $normalized[] = $email;
            }
        }

        return array_values($normalized);
    }
}
