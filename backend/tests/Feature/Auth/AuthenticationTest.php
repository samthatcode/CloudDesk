<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sanctum's EnsureFrontendRequestsAreStateful only wires up session/cookie handling
        // for requests whose Origin/Referer matches config('sanctum.stateful') — exactly as a
        // real browser request from the SPA would. Without this header the test client's
        // requests are treated as a token-based API client instead, which never touches the
        // session SetOrganizationContext relies on.
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_a_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'jane@example.test']);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.test',
            'password' => 'password123',
            'password_confirmation' => 'something-else',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_a_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertOk()->assertJsonPath('data.id', $user->id);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_a_user_can_logout(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/logout');

        $response->assertOk();
        // Sanctum::actingAs() switches the test's *default* auth guard to 'sanctum' (a mock
        // token-backed guard), which logout() correctly leaves untouched — it only needs to
        // clear the real 'web' session guard a browser-based SPA login actually uses.
        $this->assertGuest('web');
    }

    public function test_me_endpoint_resolves_the_current_organization(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create();
        $organization->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('current_organization.id', $organization->id);
    }

    public function test_switching_to_an_organization_the_user_does_not_belong_to_is_rejected(): void
    {
        $myOrg = Organization::factory()->create();
        $otherOrg = Organization::factory()->create();
        $user = User::factory()->create();
        $myOrg->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/organizations/{$otherOrg->id}/switch");

        $response->assertStatus(422);
    }

    public function test_switching_to_an_organization_the_user_belongs_to_succeeds(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        $user = User::factory()->create();
        $orgA->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);
        $orgB->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/organizations/{$orgB->id}/switch");

        $response->assertOk()->assertJsonPath('current_organization.id', $orgB->id);

        // SetOrganizationContext should now resolve orgB as current on a fresh request.
        $me = $this->getJson('/api/me');
        $me->assertJsonPath('current_organization.id', $orgB->id);
    }
}
