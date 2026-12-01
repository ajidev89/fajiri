<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Withdrawal accounts now name their routing scheme: Nigerian accounts are
 * `nuban` and US accounts are `aba`. Relabel the `local` accounts saved
 * before that. Accounts saved before 2026_11_26 have no country, so the
 * owner's country is used (and stored) for those. Snapshots on existing
 * withdrawal requests keep their history.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('withdrawal_accounts')
            ->leftJoin('users', 'users.id', '=', 'withdrawal_accounts.user_id')
            ->leftJoin('countries', 'countries.id', '=', 'users.country_id')
            ->where('withdrawal_accounts.account_type', 'local')
            ->select('withdrawal_accounts.id', 'withdrawal_accounts.country', 'countries.iso2 as user_country')
            ->orderBy('withdrawal_accounts.id')
            ->get()
            ->each(function ($account) {
                $country = strtoupper((string) ($account->country ?: $account->user_country));

                $type = match ($country) {
                    'NG' => 'nuban',
                    'US' => 'aba',
                    default => null,
                };

                if ($type === null) {
                    return;
                }

                DB::table('withdrawal_accounts')->where('id', $account->id)->update([
                    'account_type' => $type,
                    'country' => $country,
                ]);
            });
    }

    public function down(): void
    {
        DB::table('withdrawal_accounts')
            ->whereIn('account_type', ['nuban', 'aba'])
            ->update(['account_type' => 'local']);
    }
};
