<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_id',
        'parent_id',
        'label',
        'type',
        'url',
        'entry_id',
        'target',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    public function resolvedUrl(): string
    {
        if ($this->type === 'url') {
            return $this->url ?: '#';
        }

        $entry = $this->entry;

        if (! $entry instanceof Entry) {
            return '#';
        }

        $handle = $entry->contentType?->handle;

        return match ($handle) {
            'post' => '/blog/'.$entry->slug,
            'service' => '/layanan/'.$entry->slug,
            'doctor' => '/dokter/'.$entry->slug,
            'page' => '/'.$entry->slug,
            default => '/'.$entry->slug,
        };
    }
}
