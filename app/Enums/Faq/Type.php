<?php

namespace App\Enums\Faq;

use App\Http\Traits\EnumTrait;

/**
 * The original fixed FAQ types, kept for the migration that created the
 * faqs table. Types now live in the faq_types table (App\Models\FaqType).
 */
enum Type: string
{
    use EnumTrait;

    case GENERAL = 'general';
    case DONATIONS = 'donations';
    case MEMBERS = 'members';

    public function label(): string
    {
        return match ($this) {
            self::GENERAL => 'General',
            self::DONATIONS => 'Donations',
            self::MEMBERS => 'Members',
        };
    }
}
