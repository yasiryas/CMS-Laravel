<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Entry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'content_type_id',
        'author_id',
        'parent_id',
        'title',
        'slug',
        'excerpt',
        'focus_keyword',
        'content',
        'fields',
        'status',
        'featured_media_id',
        'published_at',
        'scheduled_at',
        'template',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_image',
        'og_title',
        'og_description',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'schema_type',
        'breadcrumb_title',
        'cornerstone',
        'robots_nofollow',
        'robots_advanced',
        'noindex',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'fields' => 'array',
            'status' => EntryStatus::class,
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'noindex' => 'boolean',
            'cornerstone' => 'boolean',
            'robots_nofollow' => 'boolean',
            'robots_advanced' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Entry $entry): void {
            if (blank($entry->slug)) {
                $entry->slug = Str::slug($entry->title);
            }
        });
    }

    public function contentType(): BelongsTo
    {
        return $this->belongsTo(ContentType::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(EntryRevision::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', EntryStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
