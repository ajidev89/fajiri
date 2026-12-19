<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\ReferralRewardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * From June to July 2026 the referral bonus was paid into the referrer's
 * balance when the referred person signed up, before they paid for a plan.
 * The bonus is now earned only once the referred person has a paid plan.
 *
 * This finds bonuses marked completed whose referred person has never had a
 * paid plan, takes the amount back out of the balance and marks the bonus
 * pending again. ReferralRewardService pays it once that person pays.
 *
 * Runs as a dry run unless --apply is given. A bonus the referrer no longer
 * has the balance for (already withdrawn or spent) is listed and left alone.
 */
class ReclaimEarlyReferralRewards extends Command
{
    protected $signature = 'referrals:reclaim-early-rewards {--apply : Change balances; without it, only report}';

    protected $description = 'Move referral bonuses paid before the referred person paid back to pending.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $rows = [];
        $reclaimed = 0;
        $skipped = 0;

        $rewards = Transaction::query()
            ->where('description', ReferralRewardService::DESCRIPTION)
            ->where('status', 'completed')
            ->orderBy('created_at')
            ->get();

        foreach ($rewards as $reward) {
            $referredId = $reward->metadata['referred_user_id'] ?? null;
            $referred = $referredId ? User::query()->find($referredId) : null;

            if ($referred !== null && $this->hasPaid($referred)) {
                continue;
            }

            $outcome = DB::transaction(function () use ($reward, $apply) {
                $wallet = Wallet::query()->lockForUpdate()->find($reward->wallet_id);

                if ($wallet === null) {
                    return 'no wallet';
                }

                if ((float) $wallet->balance < (float) $reward->amount) {
                    return 'skipped: balance '.$wallet->balance.' is below the bonus';
                }

                if ($apply) {
                    $wallet->decrement('balance', $reward->amount);
                    $reward->update(['status' => 'pending']);
                }

                return $apply ? 'moved to pending' : 'would move to pending';
            });

            str_starts_with($outcome, 'skipped') || $outcome === 'no wallet' ? $skipped++ : $reclaimed++;

            $rows[] = [
                $reward->reference,
                $reward->wallet_id,
                $referred?->email ?? 'deleted user',
                $reward->amount,
                $reward->created_at?->toDateString(),
                $outcome,
            ];
        }

        if ($rows === []) {
            $this->info('No referral bonuses were paid before the referred person paid.');

            return self::SUCCESS;
        }

        $this->table(['Reference', 'Wallet', 'Referred person', 'Amount', 'Paid on', 'Result'], $rows);
        $this->info(($apply ? 'Moved' : 'Would move')." {$reclaimed} bonus(es) back to pending; {$skipped} left for manual review.");

        if (! $apply) {
            $this->comment('Dry run: nothing changed. Run again with --apply to change balances.');
        }

        return self::SUCCESS;
    }

    /**
     * Whether the referred person has ever had a paid plan started: active
     * now, or replaced or cancelled after it started.
     */
    private function hasPaid(User $user): bool
    {
        return $user->plans()
            ->where('plans.price', '>', 0)
            ->whereIn('user_plans.status', ['active', 'inactive'])
            ->whereNotNull('user_plans.started_at')
            ->exists();
    }
}
