<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers the landlord dashboard/settings overview and platform-admin grant/revoke flow —
 * distinct from organization CRUD, which TenancySubdomainTest already covers.
 */
class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_counts_across_organizations(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Organization::factory()->count(2)->create(['status' => 'active']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.organizations_count', 2)
            ->assertJsonPath('data.active_organizations_count', 2)
            ->assertJsonPath('data.platform_admins_count', 1)
            ->assertJsonCount(2, 'data.recent_organizations');
    }

    public function test_settings_exposes_read_only_system_info(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/settings');

        $response->assertOk()->assertJsonStructure([
            'data' => ['app_name', 'app_env', 'mail_driver', 'queue_connection', 'php_version', 'laravel_version'],
        ]);
    }

    public function test_a_platform_admin_can_grant_access_to_an_existing_user(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $target = User::factory()->create(['is_platform_admin' => false]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/users', ['email' => $target->email]);

        $response->assertCreated()->assertJsonPath('data.email', $target->email);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_platform_admin' => true]);
    }

    public function test_granting_access_to_an_unknown_email_fails(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/users', ['email' => 'nobody@example.com']);

        $response->assertStatus(404);
    }

    public function test_a_platform_admin_can_revoke_another_admins_access(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $other = User::factory()->create(['is_platform_admin' => true]);
        Sanctum::actingAs($admin);

        $response = $this->deleteJson("/api/admin/users/{$other->id}");

        $response->assertOk();
        $this->assertDatabaseHas('users', ['id' => $other->id, 'is_platform_admin' => false]);
    }

    public function test_a_platform_admin_cannot_revoke_their_own_access(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Sanctum::actingAs($admin);

        $response = $this->deleteJson("/api/admin/users/{$admin->id}");

        $response->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_platform_admin' => true]);
    }

    public function test_a_non_platform_admin_cannot_reach_any_admin_endpoint(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->getJson('/api/admin/users')->assertStatus(403);
    }
}
