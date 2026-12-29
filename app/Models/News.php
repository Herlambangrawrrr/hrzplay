<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class News extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'thumbnail',
        'thumbnail_alt',
        'status',
        'is_featured',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'update-game' => 'Update Game',
            'esports' => 'Esports & Event',
            'tips' => 'Tips Gaming',
            'pengumuman' => 'Pengumuman HRZPLAY',
            default => 'Berita Gaming',
        };
    }
}
