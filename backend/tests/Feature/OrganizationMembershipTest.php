<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OrganizationMembershipTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');

        $this->seed(RolePermissionSeeder::class);
        $this->organization = Organization::factory()->create();
        RolePermissionSeeder::createRolesForOrganization($this->organization);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $this->organization->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->organization->id);
        $user->assignRole($role);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_an_admin_can_invite_a_brand_new_user_by_email(): void
    {
        $this->actingAsRole('admin');

        $response = $this->postJson('/api/members/invite', [
            'email' => 'new-agent@example.test',
            'role' => 'agent',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'invited')
            ->assertJsonPath('data.user.email', 'new-agent@example.test');
        $this->assertNotEmpty($response->json('data.invitation_token'));

        $newUser = User::where('email', 'new-agent@example.test')->first();
        $this->assertNotNull($newUser);
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $this->organization->id,
            'user_id' => $newUser->id,
            'status' => 'invited',
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->organization->id);
        $this->assertTrue($newUser->fresh()->hasRole('agent'));
    }

    public function test_inviting_an_existing_user_reuses_their_account_without_duplicating(): void
    {
        $existingUser = User::factory()->create(['email' => 'veteran@example.test']);
        $this->actingAsRole('admin');

        $response = $this->postJson('/api/members/invite', [
            'email' => 'veteran@example.test',
            'role' => 'viewer',
        ]);

        $response->assertCreated()->assertJsonPath('data.user.id', $existingUser->id);
        $this->assertSame(1, User::where('email', 'veteran@example.test')->count());
    }

    public function test_an_admin_cannot_invite_an_email_already_pending_or_a_member(): void
    {
        $this->actingAsRole('admin');

        $this->postJson('/api/members/invite', ['email' => 'dup@example.test', 'role' => 'agent'])
            ->assertCreated();

        $this->postJson('/api/members/invite', ['email' => 'dup@example.test', 'role' => 'agent'])
            ->assertStatus(422);
    }

    public function test_a_viewer_cannot_invite_members(): void
    {
        $this->actingAsRole('viewer');

        $this->postJson('/api/members/invite', ['email' => 'x@example.test', 'role' => 'agent'])
            ->assertStatus(403);
    }

    public function test_an_invited_user_can_accept_their_own_invitation(): void
    {
        $this->actingAsRole('admin');
        $token = $this->postJson('/api/members/invite', [
            'email' => 'invitee@example.test',
            'role' => 'agent',
        ])->json('data.invitation_token');

        $invitee = User::where('email', 'invitee@example.test')->first();
        Sanctum::actingAs($invitee);

        $response = $this->postJson("/api/accept-invite/{$token}");

        $response->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $this->organization->id,
            'user_id' => $invitee->id,
            'status' => 'active',
            'invitation_token' => null,
        ]);
    }

    public function test_accepting_someone_elses_invitation_token_is_rejected(): void
    {
        $this->actingAsRole('admin');
        $token = $this->postJson('/api/members/invite', [
            'email' => 'invitee2@example.test',
            'role' => 'agent',
        ])->json('data.invitation_token');

        $interloper = User::factory()->create();
        Sanctum::actingAs($interloper);

        $this->postJson("/api/accept-invite/{$token}")->assertStatus(403);
    }

    public function test_an_admin_can_resend_an_invite_and_the_token_changes(): void
    {
        $this->actingAsRole('admin');
        $membershipId = $this->postJson('/api/members/invite', [
            'email' => 'resend@example.test',
            'role' => 'agent',
        ])->json('data.id');
        $originalToken = OrganizationUser::find($membershipId)->invitation_token;

        $response = $this->postJson("/api/members/{$membershipId}/resend-invite");

        $response->assertOk();
        $this->assertNotSame($originalToken, $response->json('data.invitation_token'));
    }

    public function test_an_admin_can_remove_a_member_and_their_role_is_stripped(): void
    {
        $this->actingAsRole('admin');
        $inviteResponse = $this->postJson('/api/members/invite', [
            'email' => 'toremove@example.test',
            'role' => 'agent',
        ]);
        $membershipId = $inviteResponse->json('data.id');
        $removedUser = User::where('email', 'toremove@example.test')->first();

        $this->deleteJson("/api/members/{$membershipId}")->assertStatus(204);

        $this->assertDatabaseMissing('organization_user', ['id' => $membershipId]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->organization->id);
        $this->assertFalse($removedUser->fresh()->hasRole('agent'));
    }

    public function test_listing_members_requires_the_members_manage_permission(): void
    {
        $this->actingAsRole('viewer');
        $this->getJson('/api/members')->assertStatus(403);
    }

    public function test_an_admin_can_list_members(): void
    {
        $admin = $this->actingAsRole('admin');

        $response = $this->getJson('/api/members');

        $response->assertOk();
        $this->assertContains($admin->id, collect($response->json('data'))->pluck('user.id')->all());
    }
}
