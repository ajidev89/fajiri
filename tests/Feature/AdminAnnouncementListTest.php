<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Country;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Database\Seeders\AddAdminAccount;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnnouncementListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_list_only_shows_announcements_from_the_last_30_days(): void
    {
        $recent = Announcement::create(['title' => 'Recent', 'content' => 'New']);
        $old = Announcement::create(['title' => 'Old', 'content' => 'Stale']);
        $old->forceFill(['created_at' => now()->subDays(31)])->save();

        Country::create(['id' => 1, 'name' => 'Nigeria', 'iso3' => 'NGA', 'iso2' => 'NG', 'currency' => 'NGN', 'phone_code' => '+234']);
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(AddAdminAccount::class);
        Sanctum::actingAs(User::whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail());

        $this->getJson('/v1/admin/announcements')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Recent'])
            ->assertJsonMissing(['title' => 'Old']);
    }
}
