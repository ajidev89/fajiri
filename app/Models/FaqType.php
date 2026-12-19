<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of questions on the public FAQ page. Admins add their own; value
 * is the stable key stored on each FAQ, label is what visitors see.
 */
class FaqType extends Model
{
    use HasUuids;

    protected $fillable = [
        'value',
        'label',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'type', 'value');
    }

    public static function uniqueValue(string $base): string
    {
        $value = $base;

        for ($i = 2; static::where('value', $value)->exists(); $i++) {
            $value = "{$base}-{$i}";
        }

        return $value;
    }

    public static function ordered()
    {
        return static::query()->orderBy('sort_order')->orderBy('label');
    }
}
