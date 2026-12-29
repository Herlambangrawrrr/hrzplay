<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const CHANNEL_REGULAR = 'regular';
    public const CHANNEL_ROBLOX = 'roblox';

    public const MODE_SANDBOX = 'sandbox';
    public const MODE_PRODUCTION = 'production';

    protected $fillable = [
        'order_code',
        'game_id',
        'game_user_id',
        'game_zone_id',
        'customer_email',
        'total_amount',
        'status',
        'payment_status',
        'expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'total_amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Customer who owns this order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(OrderActivity::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    /**
     * Determine whether this order uses Roblox checkout.
     */
    public function isRobloxCheckout(): bool
    {
        return $this->checkout_channel === self::CHANNEL_ROBLOX;
    }

    /**
     * Determine whether this order uses regular checkout.
     */
    public function isRegularCheckout(): bool
    {
        return $this->checkout_channel === self::CHANNEL_REGULAR;
    }

    /**
     * Determine whether this order belongs to Sandbox.
     */
    public function isSandbox(): bool
    {
        return $this->payment_mode === self::MODE_SANDBOX;
    }

    /**
     * Determine whether this order belongs to Production.
     */
    public function isProduction(): bool
    {
        return $this->payment_mode === self::MODE_PRODUCTION;
    }

    public function guestInvoiceRecovery(): HasOne
    {
        return $this->hasOne(GuestInvoiceRecovery::class);
    }
}
