<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    use HasUuids;

    protected $fillable = [
        'type',
        'question',
        'answer',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /** type holds the FaqType's value. */
    public function faqType(): BelongsTo
    {
        return $this->belongsTo(FaqType::class, 'type', 'value');
    }
}
