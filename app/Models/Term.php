<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Term extends Model
{
    protected $fillable = ['taxonomy_id', 'parent_id', 'name', 'slug', 'description'];

    public function taxonomy(): BelongsTo
    {
        return $this->belongsTo(Taxonomy::class);
    }

    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(Entry::class);
    }
}
