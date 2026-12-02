<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdatePinTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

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

        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\AddAdminAccount::class);

        $this->user = User::first();
        $this->user->forceFill(['pin' => null])->save();
    }

    public function test_user_without_pin_can_set_it_without_confirmation(): void
    {
        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => '1234'])
            ->assertOk();

        $this->assertTrue(Hash::check('1234', $this->user->fresh()->pin));
    }

    public function test_numeric_pin_values_are_accepted(): void
    {
        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => 1234, 'pin_confirmation' => '1234'])
            ->assertOk();

        $this->assertTrue(Hash::check('1234', $this->user->fresh()->pin));
    }

    public function test_mismatched_confirmation_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => '1234', 'pin_confirmation' => '4321'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pin does not match');
    }

    public function test_existing_pin_requires_correct_current_pin(): void
    {
        $this->user->forceFill(['pin' => Hash::make('1111')])->save();

        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => '2222'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Current pin is required');

        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => '2222', 'current_pin' => '9999'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Current pin is incorrect');

        $this->actingAs($this->user)
            ->postJson('/v1/user/pin', ['pin' => '2222', 'current_pin' => '1111'])
            ->assertOk();

        $this->assertTrue(Hash::check('2222', $this->user->fresh()->pin));
    }
}
