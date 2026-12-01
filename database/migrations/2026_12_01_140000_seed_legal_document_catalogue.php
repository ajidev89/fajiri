<?php

use App\Enums\Legal\Document;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fajiri publishes a fixed set of legal documents (App\Enums\Legal\Document),
 * each once. Make sure every one of them exists so the admin lists all of
 * them: missing ones are added as empty drafts to fill in. Documents saved
 * under older slugs are moved onto the catalogue slug when it is free.
 * Nothing is deleted.
 */
return new class() extends Migration
{
    /** Old slugs from the terms/privacy design and the first open-ended one. */
    private const ALIASES = [
        'terms' => Document::TERMS_OF_USE,
        'terms-of-service' => Document::TERMS_OF_USE,
        'terms-and-conditions' => Document::TERMS_OF_USE,
        'privacy' => Document::PRIVACY_POLICY,
        'report-abuse-and-fraud' => Document::REPORT_ABUSE_AND_FRAUD,
    ];

    public function up(): void
    {
        foreach (self::ALIASES as $old => $document) {
            if (! DB::table('legal_documents')->where('slug', $document->value)->exists()) {
                DB::table('legal_documents')->where('slug', $old)->update(['slug' => $document->value]);
            }
        }

        $existing = DB::table('legal_documents')->pluck('slug')->all();
        $now = now();

        foreach (Document::cases() as $document) {
            if (in_array($document->value, $existing, true)) {
                continue;
            }

            DB::table('legal_documents')->insert([
                'id' => (string) Str::uuid(),
                'title' => $document->label(),
                'slug' => $document->value,
                'content' => '',
                'is_published' => false,
                'sort_order' => $document->position(),
                'published_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Remove only the drafts this migration added and nobody has written.
        DB::table('legal_documents')
            ->whereIn('slug', Document::values())
            ->where('is_published', false)
            ->where('content', '')
            ->delete();
    }
};
