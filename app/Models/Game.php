<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'category',
        'type',
        'initial',
        'tone',
        'image',
        'description',
        'id_type',
        'status',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(GameProduct::class)
            ->orderBy('sort_order');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}