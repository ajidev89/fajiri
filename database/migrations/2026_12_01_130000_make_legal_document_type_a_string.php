<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * legal_documents.type was a database enum fixed to the types that existed
 * when the table was created, so new types could not be saved. Make it a
 * plain string; App\Enums\Legal\Type and the route binding decide which
 * values are allowed, so adding a type no longer needs a migration.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->string('type', 64)->change();
        });
    }

    public function down(): void
    {
        // Documents of the newer types cannot fit the old enum column.
        DB::table('legal_documents')->whereNotIn('type', ['terms', 'privacy'])->delete();

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->enum('type', ['terms', 'privacy'])->change();
        });
    }
};
