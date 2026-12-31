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
        'title_en',
        'excerpt_en',
        'content_en',
        'thumbnail_alt_en',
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

    public function getContentLocaleAttribute(): string
    {
        return app()->getLocale() === 'en' && filled($this->title_en) && filled($this->content_en) ? 'en' : 'id';
    }

    public function getLocalizedTitleAttribute(): string
    {
        return $this->content_locale === 'en' ? $this->title_en : $this->title;
    }

    public function getLocalizedContentAttribute(): string
    {
        return $this->content_locale === 'en' ? $this->content_en : $this->content;
    }

    public function getLocalizedExcerptAttribute(): ?string
    {
        return $this->content_locale === 'en' ? $this->excerpt_en : $this->excerpt;
    }

    public function getLocalizedAltAttribute(): string
    {
        return ($this->content_locale === 'en' ? $this->thumbnail_alt_en : $this->thumbnail_alt) ?: $this->localized_title;
    }

    public function getCategoryLabelAttribute(): string
    {
        return __('news.category_'.(in_array($this->category, ['update-game', 'esports', 'tips', 'pengumuman'], true) ? $this->category : 'general'));
    }
}
