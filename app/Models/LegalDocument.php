<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The slug is the document's public URL (/legal/{slug}) and is unique.
 * Admins can add as many documents as they need.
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
        // With no slug given, make one from the title, numbered when taken.
        static::creating(function (LegalDocument $document) {
            if (! filled($document->slug)) {
                $document->slug = static::uniqueSlug($document->title);
            }
        });

        // Stamp the first time a document goes live; keep it on later edits.
        static::saving(function (LegalDocument $document) {
            if ($document->is_published && ! $document->published_at) {
                $document->published_at = now();
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'document';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
