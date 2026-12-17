<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    protected $fillable = [
        'user_id',
        'to_email',
        'subject',
        'type',
        'status',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function recordSend(?int $userId, string $toEmail, string $subject, string $type = 'umum', string $status = 'terkirim', ?string $error = null): self
    {
        return static::create([
            'user_id' => $userId,
            'to_email' => $toEmail,
            'subject' => $subject,
            'type' => $type,
            'status' => $status,
            'error_message' => $error,
            'sent_at' => now(),
        ]);
    }
}
