<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailDelivery extends Model
{
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'message_id',
        'from_email',
        'from_name',
        'to_emails',
        'cc_emails',
        'recipient_count',
        'subject',
        'content_html',
        'content_text',
        'status',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'error_message',
        'error_code',
        'ip_address',
        'user_agent',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'to_emails' => 'array',
            'cc_emails' => 'array',
            'recipient_count' => 'integer',
            'smtp_port' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
