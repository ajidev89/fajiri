<?php

namespace App\Models;

use App\Http\Traits\SluggableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    use HasUuids, SluggableTrait;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'is_published',
        'sort_order',
        'published_at',
    ];

    protected $attributes = [
        'is_published' => false,
        'sort_order' => 0,
    ];

    public $sluggable = [
        'source' => 'title',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Stamp the first time a document goes live; keep it on later edits.
        static::saving(function (LegalDocument $document) {
            if ($document->is_published && ! $document->published_at) {
                $document->published_at = now();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
