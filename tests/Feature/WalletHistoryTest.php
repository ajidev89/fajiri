<?php

namespace Tests\Feature;

use App\Enums\User\AccountType;
use App\Enums\User\Status;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AddAdminAccount;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WalletHistoryTest extends TestCase
{
    use RefreshDatabase;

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
    }

    public function test_user_sees_only_their_own_wallet_history_newest_first(): void
    {
        $user = $this->member('me@example.com');
        $wallet = $user->wallet()->create(['currency' => 'NGN', 'balance' => 0]);
        $wallet->transactions()->create([
            'amount' => 5000, 'type' => 'deposit', 'description' => 'Referral bonus',
            'reference' => 'REF-1', 'status' => 'pending',
        ])->forceFill(['created_at' => now()->subDay()])->save();
        $wallet->transactions()->create([
            'amount' => 2000, 'type' => 'withdrawal', 'description' => 'Withdrawal',
            'reference' => 'WTH-1', 'status' => 'completed',
        ]);

        $other = $this->member('other@example.com');
        $other->wallet()->create(['currency' => 'NGN', 'balance' => 0])->transactions()->create([
            'amount' => 100, 'type' => 'deposit', 'reference' => 'OTHER', 'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->getJson('/v1/user/transactions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reference', 'WTH-1')
            ->assertJsonPath('data.1.reference', 'REF-1')
            ->assertJsonPath('data.1.status', 'pending')
            ->assertJsonPath('data.1.currency', 'NGN')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_user_without_a_wallet_gets_an_empty_history(): void
    {
        $this->actingAs($this->member('new@example.com'))
            ->getJson('/v1/user/transactions')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_leave_out_pending_and_page_through_a_users_history(): void
    {
        $this->seed(AddAdminAccount::class);
        $admin = User::whereHas('role', fn ($query) => $query->where('slug', 'super-admin'))->first();

        $user = $this->member('me@example.com');
        $wallet = $user->wallet()->create(['currency' => 'CAD', 'balance' => 0]);
        foreach (range(1, 12) as $i) {
            $wallet->transactions()->create([
                'amount' => 5, 'type' => 'deposit', 'description' => 'Referral bonus',
                'reference' => "DONE-{$i}", 'status' => 'completed',
            ])->forceFill(['created_at' => now()->subMinutes($i)])->save();
        }
        $wallet->transactions()->create([
            'amount' => 5, 'type' => 'deposit', 'description' => 'Referral bonus',
            'reference' => 'WAITING', 'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->getJson("/v1/users/{$user->id}/transactions")
            ->assertOk()
            ->assertJsonPath('meta.total', 13);

        $this->actingAs($admin)
            ->getJson("/v1/users/{$user->id}/transactions?exclude_status=pending&per_page=10")
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.reference', 'DONE-1')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAs($admin)
            ->getJson("/v1/users/{$user->id}/transactions?exclude_status=pending&per_page=10&page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.reference', 'DONE-12');
    }

    private function member(string $email): User
    {
        return User::create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'role_id' => Role::where('slug', 'user')->first()->id,
            'country_id' => 1,
            'account_type' => AccountType::IDENTIFIED_MEMBERSHIP,
            'email_verified_at' => now(),
            'status' => Status::ACTIVE,
        ]);
    }
}
