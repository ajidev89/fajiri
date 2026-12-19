<?php

namespace Tests\Feature;

use App\Enums\Legal\Document;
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

    public function test_all_catalogue_documents_start_as_drafts(): void
    {
        $this->assertSame(count(Document::cases()), LegalDocument::count());

        $this->actingAs($this->admin)
            ->getJson('/v1/admin/legal?per_page=50')
            ->assertOk()
            ->assertJsonCount(11, 'data')
            ->assertJsonPath('data.0.slug', 'terms-of-use')
            ->assertJsonPath('data.0.title', 'Terms of Use')
            ->assertJsonPath('data.0.is_published', false)
            ->assertJsonPath('data.10.slug', 'lifetime-membership-agreement')
            ->assertJsonMissingPath('data.0.content');

        $this->getJson('/v1/legal')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_edit_and_publish_a_document(): void
    {
        $id = $this->document(Document::TERMS_OF_USE)->id;

        $updated = $this->actingAs($this->admin)
            ->putJson("/v1/admin/legal/{$id}", [
                'title' => 'Terms of Use (2026)',
                'content' => '<p>Be kind.</p>',
                'is_published' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Terms of Use (2026)')
            ->assertJsonPath('data.slug', 'terms-of-use')
            ->assertJsonPath('data.is_published', true);

        $this->assertNotNull($updated->json('data.published_at'));

        $this->actingAs($this->admin)
            ->getJson("/v1/admin/legal/{$id}")
            ->assertOk()
            ->assertJsonPath('data.content', '<p>Be kind.</p>');

        $this->actingAs($this->admin)
            ->getJson('/v1/admin/legal?status=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);
    }

    public function test_admin_can_add_as_many_documents_as_they_need(): void
    {
        $refund = $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Refund Policy',
                'content' => '<p>Refunds within 14 days.</p>',
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'refund-policy')
            ->assertJsonPath('data.title', 'Refund Policy')
            ->assertJsonPath('data.sort_order', 11);

        // Same title again: the link is numbered rather than refused.
        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Refund Policy',
                'content' => '<p>Second copy.</p>',
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'refund-policy-2')
            ->assertJsonPath('data.sort_order', 12);

        // A custom link is cleaned up into a slug.
        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Cookie Notice',
                'slug' => 'Cookies & Tracking',
                'content' => '<p>We use cookies.</p>',
                'sort_order' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'cookies-tracking')
            ->assertJsonPath('data.sort_order', 3);

        $this->assertSame(14, LegalDocument::count());
        $this->assertNotNull($refund->json('data.id'));
    }

    public function test_a_link_already_in_use_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'title' => 'Another privacy policy',
                'slug' => 'privacy-policy',
                'content' => '<p>Copy.</p>',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug' => 'already uses this link']);

        $this->assertSame(1, LegalDocument::where('slug', 'privacy-policy')->count());
    }

    public function test_a_deleted_document_can_be_added_again(): void
    {
        $donation = $this->document(Document::DONATION_POLICY);

        $this->actingAs($this->admin)
            ->deleteJson("/v1/admin/legal/{$donation->id}")
            ->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/v1/admin/legal/catalogue')
            ->assertOk()
            ->assertJsonCount(11, 'data')
            ->assertJsonPath('data.0.slug', 'terms-of-use')
            ->assertJsonPath('data.0.title', 'Terms of Use')
            ->assertJsonPath('data.0.document_id', $this->document(Document::TERMS_OF_USE)->id)
            ->assertJsonPath('data.8.slug', 'donation-policy')
            ->assertJsonPath('data.8.document_id', null);

        $created = $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', [
                'slug' => 'donation-policy',
                'content' => '<p>Donations are final.</p>',
                'is_published' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'donation-policy')
            ->assertJsonPath('data.title', 'Donation Policy')
            ->assertJsonPath('data.sort_order', 8)
            ->assertJsonPath('data.is_published', true);

        $this->actingAs($this->admin)
            ->getJson('/v1/admin/legal/catalogue')
            ->assertJsonPath('data.8.document_id', $created->json('data.id'));
    }

    public function test_public_only_sees_published_documents(): void
    {
        $this->document(Document::CODE_OF_CONDUCT)->update([
            'content' => '<p>Respect everyone.</p>',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $this->document(Document::BRAND_GUIDELINES)->update([
            'content' => '<p>Use the logo well.</p>',
            'is_published' => true,
            'sort_order' => 0,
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
        $id = $this->document(Document::TERMS_OF_USE)->id;

        $this->actingAs($this->admin)
            ->putJson("/v1/admin/legal/{$id}", ['title' => '', 'content' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);

        $this->actingAs($this->admin)
            ->postJson('/v1/admin/legal', ['content' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->app['auth']->forgetGuards();

        $this->postJson('/v1/admin/legal', ['slug' => 'terms-of-use', 'content' => 'y'])
            ->assertUnauthorized();
        $this->getJson('/v1/admin/legal/catalogue')->assertUnauthorized();
    }

    public function test_admin_can_download_a_document_as_pdf(): void
    {
        $document = LegalDocument::query()->firstOrFail();
        $document->update(['content' => '<h2>Section one</h2><p>Terms apply.</p>']);

        $response = $this->actingAs($this->admin)
            ->get("/v1/admin/legal/{$document->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString("{$document->slug}.pdf", $response->headers->get('Content-Disposition'));

        $this->app['auth']->forgetGuards();
        $this->get("/v1/admin/legal/{$document->id}/pdf", ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_anyone_can_download_a_published_document_as_pdf_by_id_or_slug(): void
    {
        [$published, $draft] = LegalDocument::query()->take(2)->get()->all();
        $published->update(['content' => '<p>Terms apply.</p>', 'is_published' => true, 'published_at' => now()]);

        foreach ([$published->id, $published->slug] as $key) {
            $response = $this->get("/v1/legal/{$key}/pdf")
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }

        $this->getJson("/v1/legal/{$draft->id}/pdf")->assertNotFound();
        $this->getJson("/v1/legal/{$draft->slug}/pdf")->assertNotFound();
    }

    private function document(Document $document): LegalDocument
    {
        return LegalDocument::where('slug', $document->value)->firstOrFail();
    }
}
