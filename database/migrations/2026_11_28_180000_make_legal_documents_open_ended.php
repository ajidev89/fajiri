<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Legal documents started as two fixed types (terms, privacy). Admins now
 * create as many as they need, so each document gets a slug, a draft or
 * published state and an order instead of a type.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
            $table->boolean('is_published')->default(false)->after('content');
            $table->unsignedInteger('sort_order')->default(0)->after('is_published');
            $table->timestamp('published_at')->nullable()->after('sort_order');
        });

        // Anything saved under the old design was already public, so keep it live.
        $taken = [];
        foreach (DB::table('legal_documents')->orderBy('created_at')->get() as $index => $row) {
            $base = Str::slug($row->title) ?: $row->type;
            $slug = $base;
            for ($i = 1; in_array($slug, $taken, true); $i++) {
                $slug = "{$base}-{$i}";
            }
            $taken[] = $slug;

            DB::table('legal_documents')->where('id', $row->id)->update([
                'slug' => $slug,
                'is_published' => true,
                'sort_order' => $index,
                'published_at' => $row->updated_at ?? now(),
            ]);
        }

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropUnique(['type']);
        });

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->string('slug')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        // Only two documents fit the old design; keep the earliest of each kind.
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->enum('type', ['terms', 'privacy'])->nullable()->after('id');
        });

        $keep = [];
        foreach (DB::table('legal_documents')->orderBy('created_at')->get() as $row) {
            $type = str_contains($row->slug, 'privacy') ? 'privacy' : 'terms';
            if (isset($keep[$type])) {
                DB::table('legal_documents')->where('id', $row->id)->delete();

                continue;
            }
            $keep[$type] = true;
            DB::table('legal_documents')->where('id', $row->id)->update(['type' => $type]);
        }

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropColumn(['slug', 'is_published', 'sort_order', 'published_at']);
            $table->unique('type');
        });
    }
};
