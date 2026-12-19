<?php

namespace Tests\Feature;

use App\Enums\User\AccountType;
use App\Enums\User\Status;
use App\Http\Repository\PlanRepository;
use App\Http\Traits\PlanActivationTrait;
use App\Models\Country;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\ReferralRewardService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReferralRewardTest extends TestCase
{
    use RefreshDatabase;

    protected Role $userRole;

    protected function setUp(): void
    {
        parent::setUp();

        Country::create([
            'id' => 1,
            'name' => 'Nigeria',
            'iso3' => 'NGA',
            'iso2' => 'NG',
            'currency' => 'NGN',
            'phone_code' => '+234',
        ]);

        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->userRole = Role::where('slug', 'user')->first();
    }

    public function test_referral_reward_stays_pending_until_the_referred_user_has_a_plan(): void
    {
        $referrer = $this->createMember('referrer@example.com');
        $referrer->wallet()->create(['currency' => 'NGN', 'balance' => 0]);

        $referred = $this->createMember('referred@example.com', $referrer->id);
        $referred->wallet()->create(['currency' => 'NGN', 'balance' => 10000]);

        app(ReferralRewardService::class)->recordPending($referred);

        $this->assertSame(0.0, (float) $referrer->wallet()->first()->balance);
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $referrer->wallet()->first()->id,
            'description' => 'Referral bonus',
            'status' => 'pending',
            'amount' => 5000,
        ]);

        app(ReferralRewardService::class)->releaseIfEligible($referred->fresh());

        $this->assertSame(0.0, (float) $referrer->wallet()->first()->balance);
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $referrer->wallet()->first()->id,
            'status' => 'pending',
        ]);

        Mail::fake();
        $plan = $this->createPlan('Bronze', 5000);
        app(PlanRepository::class)->subscribeUser($referred, $plan->id);

        $this->assertSame(5000.0, (float) $referrer->wallet()->first()->balance);
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $referrer->wallet()->first()->id,
            'description' => 'Referral bonus',
            'status' => 'completed',
            'amount' => 5000,
        ]);
        $this->assertSame(1, $referrer->wallet()->first()->transactions()->where('description', 'Referral bonus')->count());
    }

    public function test_activating_a_plan_releases_a_pending_referral_reward_once(): void
    {
        $referrer = $this->createMember('referrer-pay@example.com');
        $referrer->wallet()->create(['currency' => 'NGN', 'balance' => 0]);

        $referred = $this->createMember('referred-pay@example.com', $referrer->id);
        app(ReferralRewardService::class)->recordPending($referred);

        $plan = $this->createPlan('Silver', 10000);
        $activator = new class()
        {
            use PlanActivationTrait;

            public function run(User $user, Plan $plan): void
            {
                $this->activateUserPlan($user, $plan, 'paystack', 'SUB_123');
            }
        };

        $activator->run($referred, $plan);
        $activator->run($referred->fresh(), $plan);

        $this->assertSame(5000.0, (float) $referrer->wallet()->first()->balance);
        $this->assertSame(1, $referrer->wallet()->first()->transactions()->where('description', 'Referral bonus')->count());
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $referrer->wallet()->first()->id,
            'status' => 'completed',
        ]);
    }

    public function test_rewards_paid_before_the_referred_person_paid_go_back_to_pending(): void
    {
        Mail::fake();
        $referrer = $this->createMember('referrer@example.com');
        $wallet = $referrer->wallet()->create(['currency' => 'NGN', 'balance' => 0]);

        // Paid at sign-up by the old code; neither referred person has paid yet.
        $unpaid = $this->createMember('unpaid@example.com', $referrer->id);
        $this->oldStyleReward($wallet, $unpaid);

        $paid = $this->createMember('paid@example.com', $referrer->id);
        $paid->wallet()->create(['currency' => 'NGN', 'balance' => 5000]);
        $this->oldStyleReward($wallet, $paid);
        app(PlanRepository::class)->subscribeUser($paid, $this->createPlan('Bronze', 5000)->id);

        $this->assertSame(10000.0, (float) $wallet->fresh()->balance);

        // Dry run changes nothing.
        $this->artisan('referrals:reclaim-early-rewards')->assertSuccessful();
        $this->assertSame(10000.0, (float) $wallet->fresh()->balance);

        $this->artisan('referrals:reclaim-early-rewards --apply')->assertSuccessful();

        $this->assertSame(5000.0, (float) $wallet->fresh()->balance);
        $this->assertSame('pending', $this->rewardFor($unpaid)->status);
        $this->assertSame('completed', $this->rewardFor($paid)->status);

        // Once the unpaid person pays, the bonus is paid once.
        $unpaid->wallet()->create(['currency' => 'NGN', 'balance' => 5000]);
        app(PlanRepository::class)->subscribeUser($unpaid, $this->createPlan('Silver', 5000)->id);

        $this->assertSame(10000.0, (float) $wallet->fresh()->balance);
        $this->assertSame('completed', $this->rewardFor($unpaid)->status);

        // Running again finds nothing to change.
        $this->artisan('referrals:reclaim-early-rewards --apply')->assertSuccessful();
        $this->assertSame(10000.0, (float) $wallet->fresh()->balance);
    }

    public function test_a_reward_already_withdrawn_is_left_for_review(): void
    {
        $referrer = $this->createMember('referrer@example.com');
        $wallet = $referrer->wallet()->create(['currency' => 'NGN', 'balance' => 0]);
        $unpaid = $this->createMember('unpaid@example.com', $referrer->id);
        $this->oldStyleReward($wallet, $unpaid);
        $wallet->update(['balance' => 1000]);

        $this->artisan('referrals:reclaim-early-rewards --apply')->assertSuccessful();

        $this->assertSame(1000.0, (float) $wallet->fresh()->balance);
        $this->assertSame('completed', $this->rewardFor($unpaid)->status);
    }

    /** What the June–July 2026 code did at sign-up. */
    private function oldStyleReward(Wallet $wallet, User $referred): void
    {
        $wallet->increment('balance', 5000);
        $wallet->transactions()->create([
            'amount' => 5000,
            'type' => 'deposit',
            'description' => 'Referral bonus',
            'reference' => 'REF-'.Str::upper(Str::random(10)),
            'status' => 'completed',
            'metadata' => ['referred_user_id' => $referred->id],
        ]);
    }

    private function rewardFor(User $referred): Transaction
    {
        return Transaction::query()
            ->where('description', 'Referral bonus')
            ->where('metadata->referred_user_id', $referred->id)
            ->sole();
    }

    private function createPlan(string $name, float $price): Plan
    {
        return Plan::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'price' => $price,
            'currency' => 'NGN',
            'duration' => 30,
            'status' => true,
        ]);
    }

    private function createMember(string $email, ?string $referredBy = null): User
    {
        return User::create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'role_id' => $this->userRole->id,
            'country_id' => 1,
            'account_type' => AccountType::IDENTIFIED_MEMBERSHIP,
            'email_verified_at' => now(),
            'status' => Status::ACTIVE,
            'referred_by' => $referredBy,
        ]);
    }
}
