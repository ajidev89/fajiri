<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Canadian members can be paid by Interac e-Transfer, sent to an email
 * address or mobile number instead of a bank account.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawal_accounts', function (Blueprint $table) {
            $table->string('interac_contact')->nullable()->after('account_holder_address');
        });
    }

    public function down(): void
    {
        Schema::table('withdrawal_accounts', function (Blueprint $table) {
            $table->dropColumn('interac_contact');
        });
    }
};
