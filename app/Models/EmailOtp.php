<?php

namespace App\Models;

use Database\Factories\EmailOtpFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailOtp extends Model
{
    public const PURPOSE_REGISTER = 'register';

    public const PURPOSE_LOGIN = 'login';

    /** @use HasFactory<EmailOtpFactory> */
    use HasFactory;

    protected $table = 'email_otps';

    protected $fillable = [
        'user_id',
        'email',
        'otp_code',
        'purpose',
        'attempts',
        'is_used',
        'expires_at',
    ];

    protected $hidden = [
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'is_used' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
