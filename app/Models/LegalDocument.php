<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The slug identifies the document (see App\Enums\Legal\Document) and is
 * unique, so the same document cannot exist twice.
 */
class LegalDocument extends Model
{
    use HasUuids;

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
        // The API always sends a catalogue slug; this only covers code that
        // creates a document from a title. No numbered copies are made: a
        // slug that already exists fails the unique index.
        static::creating(function (LegalDocument $document) {
            if (! filled($document->slug)) {
                $document->slug = Str::slug($document->title);
            }
        });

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
