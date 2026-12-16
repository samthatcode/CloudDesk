<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers the landlord/tenant subdomain model: SetOrganizationContext::resolveFromHost()
 * takes priority over the session, a non-member is rejected rather than silently falling
 * back to one of their other organizations, and login itself enforces the same boundary.
 */
class TenancySubdomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * A relative URI is resolved against config('app.url') by Laravel's test client, which
     * would never carry a tenant subdomain — an absolute URL is the reliable way to put a
     * specific Host on the test request (Symfony's Request::create() derives it from the URL).
     */
    private function tenantUrl(string $slug, string $path): string
    {
        return "http://{$slug}.cloud_desk.test{$path}";
    }

    public function test_a_tenant_subdomain_resolves_that_organization_regardless_of_session(): void
    {
        $acme = Organization::factory()->create(['slug' => 'acme']);
        $northwind = Organization::factory()->create(['slug' => 'northwind']);
        $user = User::factory()->create();
        $acme->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);
        $northwind->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        Sanctum::actingAs($user);

        // The session would otherwise resolve to whichever org was attached first; visiting
        // northwind's subdomain must win over that regardless.
        $response = $this->getJson($this->tenantUrl('northwind', '/api/me'));

        $response->assertOk()->assertJsonPath('current_organization.id', $northwind->id);
    }

    public function test_a_tenant_subdomain_rejects_a_user_who_is_not_a_member(): void
    {
        Organization::factory()->create(['slug' => 'acme']);
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->getJson($this->tenantUrl('acme', '/api/me'));

        $response->assertStatus(403);
    }

    public function test_login_on_a_tenant_subdomain_rejects_credentials_for_a_different_organization(): void
    {
        Organization::factory()->create(['slug' => 'acme']);
        $northwind = Organization::factory()->create(['slug' => 'northwind']);
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $northwind->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        $response = $this->postJson($this->tenantUrl('acme', '/api/login'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_login_on_a_tenant_subdomain_succeeds_for_a_member(): void
    {
        $acme = Organization::factory()->create(['slug' => 'acme']);
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $acme->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        $response = $this->postJson($this->tenantUrl('acme', '/api/login'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_platform_admin_can_create_an_organization(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/organizations', ['name' => 'New Co']);

        $response->assertCreated()->assertJsonPath('data.slug', 'new-co');
        $this->assertDatabaseHas('organizations', ['slug' => 'new-co']);
    }

    public function test_a_non_platform_admin_cannot_create_an_organization(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/admin/organizations', ['name' => 'New Co']);

        $response->assertStatus(403);
    }

    public function test_sidebar_hides_a_module_the_user_lacks_permission_for(): void
    {
        $this->artisan('db:seed', ['--class' => \Database\Seeders\ModuleSeeder::class]);

        $organization = Organization::factory()->create();
        RolePermissionSeeder::createRolesForOrganization($organization);

        $viewer = User::factory()->create();
        $organization->users()->attach($viewer->id, ['status' => 'active', 'joined_at' => now()]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($organization->id);
        $viewer->assignRole('viewer');

        Sanctum::actingAs($viewer);

        $response = $this->getJson('/api/sidebar');

        $response->assertOk();
        $labels = collect($response->json('data'))->pluck('label');
        $this->assertNotContains('Settings', $labels);

        $manageItems = collect($response->json('data'))->firstWhere('label', 'Manage')['children'] ?? [];
        $this->assertNotContains('Members', collect($manageItems)->pluck('label'));
    }
}
