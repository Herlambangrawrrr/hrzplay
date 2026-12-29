<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestInvoiceRecovery extends Model
{
    public const MAX_ATTEMPTS = 5;

    public const OTP_LENGTH = 8;

    public const OTP_EXPIRATION_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    protected $guarded = ['*'];

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'attempts' => 'integer',
            'requested_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_recovered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function hasActiveCode(): bool
    {
        return is_string($this->code_hash)
            && strlen($this->code_hash) === 64
            && $this->expires_at !== null
            && $this->expires_at->isFuture()
            && $this->attempts < self::MAX_ATTEMPTS;
    }
}
