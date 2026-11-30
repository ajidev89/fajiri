<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\LegalDocument;
use App\Models\User;
use Database\Seeders\AddAdminAccount;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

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
        $this->seed(AddAdminAccount::class);

        $this->admin = User::whereHas('role', function ($query) {
            $query->where('slug', 'super-admin');
        })->first();
    }

    public function test_admin_can_create_update_list_and_delete_documents(): void
    {
        $created = $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Terms of Use',
                'content' => '<p>Be kind.</p>',
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'terms-of-use')
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.published_at', null);

        $id = $created->json('data.id');

        $updated = $this->actingAs($this->admin)
            ->putJson("/v1/admin/legal/{$id}", [
                'title' => 'Terms of Use (2026)',
                'content' => '<p>Updated.</p>',
                'is_published' => true,
                'sort_order' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Terms of Use (2026)')
            ->assertJsonPath('data.slug', 'terms-of-use')
            ->assertJsonPath('data.is_published', true);

        $this->assertNotNull($updated->json('data.published_at'));

        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Donation Policy',
                'content' => '<p>Donations are final.</p>',
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/v1/admin/legal?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Donation Policy')
            ->assertJsonMissingPath('data.0.content');

        $this->actingAs($this->admin)
            ->getJson("/v1/admin/legal/{$id}")
            ->assertOk()
            ->assertJsonPath('data.content', '<p>Updated.</p>');

        $this->actingAs($this->admin)
            ->deleteJson("/v1/admin/legal/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('legal_documents', ['id' => $id]);
    }

    public function test_titles_that_clash_get_unique_slugs(): void
    {
        $first = LegalDocument::create(['title' => 'Privacy Policy', 'content' => 'a']);
        $second = LegalDocument::create(['title' => 'Privacy Policy', 'content' => 'b']);

        $this->assertSame('privacy-policy', $first->slug);
        $this->assertSame('privacy-policy-1', $second->slug);
    }

    public function test_public_only_sees_published_documents(): void
    {
        LegalDocument::create([
            'title' => 'Code of Conduct',
            'content' => '<p>Respect everyone.</p>',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        LegalDocument::create([
            'title' => 'Brand Guidelines',
            'content' => '<p>Use the logo well.</p>',
            'is_published' => true,
            'sort_order' => 0,
        ]);
        LegalDocument::create([
            'title' => 'Lifetime Membership Agreement',
            'content' => '<p>Draft.</p>',
        ]);

        $this->getJson('/v1/legal')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'brand-guidelines')
            ->assertJsonPath('data.1.slug', 'code-of-conduct')
            ->assertJsonMissingPath('data.0.content');

        $this->getJson('/v1/legal/code-of-conduct')
            ->assertOk()
            ->assertJsonPath('data.content', '<p>Respect everyone.</p>');

        $this->getJson('/v1/legal/lifetime-membership-agreement')->assertNotFound();
        $this->getJson('/v1/legal/does-not-exist')->assertNotFound();
    }

    public function test_validation_and_auth(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', ['title' => '', 'content' => ''])
            ->assertUnprocessable();

        $this->app['auth']->forgetGuards();

        $this->postJson('/v1/admin/legal', ['title' => 'x', 'content' => 'y'])
            ->assertUnauthorized();
    }
}
