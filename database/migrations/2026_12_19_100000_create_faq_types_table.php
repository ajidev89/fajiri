<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * FAQ types were a fixed list (general, donations, members). Admins now add
 * their own, so types get a table and faqs.type becomes a plain string that
 * holds a type's value. The three existing types are kept, in the same order.
 */
return new class() extends Migration
{
    private const DEFAULTS = [
        'general' => 'General',
        'donations' => 'Donations',
        'members' => 'Members',
    ];

    public function up(): void
    {
        Schema::create('faq_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('value', 100)->unique();
            $table->string('label', 100);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $position = 0;
        foreach (self::DEFAULTS as $value => $label) {
            DB::table('faq_types')->insert([
                'id' => (string) Str::uuid(),
                'value' => $value,
                'label' => $label,
                'sort_order' => $position++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('faqs', function (Blueprint $table) {
            $table->string('type', 100)->change();
            $table->index('type');
        });
    }

    public function down(): void
    {
        // Only the original types fit the old column; move others to general.
        DB::table('faqs')
            ->whereNotIn('type', array_keys(self::DEFAULTS))
            ->update(['type' => 'general']);

        Schema::table('faqs', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->enum('type', array_keys(self::DEFAULTS))->change();
        });

        Schema::dropIfExists('faq_types');
    }
};
