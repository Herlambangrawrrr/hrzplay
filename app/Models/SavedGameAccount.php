<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedGameAccount extends Model
{
    protected $fillable = [
        'label',
        'is_favorite',
    ];

    protected $attributes = [
        'game_zone_id' => '',
        'is_favorite' => false,
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'game_id' => 'integer',
            'is_favorite' => 'boolean',
            'last_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function setGameZoneIdAttribute(?string $value): void
    {
        $this->attributes['game_zone_id'] = trim($value ?? '');
    }
}
