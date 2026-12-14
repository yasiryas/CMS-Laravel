<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShortLink extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'title',
        'destination_url',
        'clicks',
        'is_active',
        'last_clicked_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clicks' => 'integer',
            'is_active' => 'boolean',
            'last_clicked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shortUrl(): string
    {
        return route('short-links.redirect', $this->code);
    }
}
