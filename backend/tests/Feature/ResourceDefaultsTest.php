<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers a bug class found while building the CRUD endpoints: Eloquent's create() leaves an
 * omitted column's in-memory value as null even when the database applies a default for it,
 * so an immediate API response could show e.g. "order": null instead of the real "order": 0
 * the row actually got. Each of these asserts the *response*, not just the database row.
 */
class ResourceDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');

        $this->seed(RolePermissionSeeder::class);
        $organization = Organization::factory()->create();
        RolePermissionSeeder::createRolesForOrganization($organization);

        $user = User::factory()->create();
        $organization->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($organization->id);
        $user->assignRole('admin');

        Sanctum::actingAs($user);
    }

    public function test_a_category_created_without_an_order_reports_the_real_default_in_the_response(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => 'General',
            'slug' => 'general',
        ]);

        $response->assertCreated()->assertJsonPath('data.order', 0);
    }

    public function test_a_department_created_without_is_default_reports_false_not_null(): void
    {
        $response = $this->postJson('/api/departments', ['name' => 'Support']);

        $response->assertCreated()->assertJsonPath('data.is_default', false);
    }

    public function test_a_tag_created_without_a_color_reports_the_real_default_hex(): void
    {
        $response = $this->postJson('/api/tags', ['name' => 'urgent']);

        $response->assertCreated()->assertJsonPath('data.color', '#7c7f93');
    }

    public function test_a_kb_article_created_without_status_reports_draft_not_null(): void
    {
        $response = $this->postJson('/api/knowledge-base-articles', [
            'title' => 'Getting started',
            'slug' => 'getting-started',
            'content' => 'Body.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.is_public', true)
            ->assertJsonPath('data.views_count', 0);
    }

    public function test_a_kb_category_created_without_an_order_reports_the_real_default(): void
    {
        $response = $this->postJson('/api/knowledge-base-categories', [
            'name' => 'FAQ',
            'slug' => 'faq',
        ]);

        $response->assertCreated()->assertJsonPath('data.order', 0);
    }
}
