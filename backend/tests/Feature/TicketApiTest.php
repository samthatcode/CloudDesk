<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');

        $this->seed(RolePermissionSeeder::class);
        $this->organization = Organization::factory()->create();
        RolePermissionSeeder::createRolesForOrganization($this->organization);
        $this->customer = Customer::factory()->create(['organization_id' => $this->organization->id]);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $this->organization->users()->attach($user->id, ['status' => 'active', 'joined_at' => now()]);

        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->organization->id);
        $user->assignRole($role);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_an_admin_can_create_list_show_update_and_delete_a_ticket(): void
    {
        $admin = $this->actingAsRole('admin');

        $create = $this->postJson('/api/tickets', [
            'subject' => 'Cannot log in',
            'customer_id' => $this->customer->id,
            'body' => 'The customer reports a login failure.',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.number', 1)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.messages.0.author.name', $admin->name);
        $ticketId = $create->json('data.id');

        $this->getJson('/api/tickets')->assertOk()->assertJsonPath('data.0.id', $ticketId);
        $this->getJson("/api/tickets/{$ticketId}")->assertOk()->assertJsonPath('data.subject', 'Cannot log in');

        $update = $this->putJson("/api/tickets/{$ticketId}", ['status' => 'resolved']);
        $update->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->assertNotNull($update->json('data.resolved_at'));

        $this->deleteJson("/api/tickets/{$ticketId}")->assertStatus(204);
        $this->assertSoftDeleted('tickets', ['id' => $ticketId]);
    }

    public function test_a_viewer_cannot_create_a_ticket(): void
    {
        $this->actingAsRole('viewer');

        $response = $this->postJson('/api/tickets', [
            'subject' => 'Cannot log in',
            'customer_id' => $this->customer->id,
            'body' => 'Body.',
        ]);

        $response->assertStatus(403);
    }

    public function test_a_viewer_can_still_list_and_view_tickets(): void
    {
        $this->actingAsRole('admin');
        $ticketId = $this->postJson('/api/tickets', [
            'subject' => 'Billing question',
            'customer_id' => $this->customer->id,
            'body' => 'Body.',
        ])->json('data.id');

        $this->actingAsRole('viewer');

        $this->getJson('/api/tickets')->assertOk();
        $this->getJson("/api/tickets/{$ticketId}")->assertOk();
    }

    public function test_a_ticket_belonging_to_another_organization_is_not_found(): void
    {
        $otherOrg = Organization::factory()->create();
        RolePermissionSeeder::createRolesForOrganization($otherOrg);
        $otherCustomer = Customer::factory()->create(['organization_id' => $otherOrg->id]);

        $this->actingAsRole('admin'); // admin of $this->organization

        // Temporarily act as an admin of the OTHER org to create a ticket there.
        $otherAdmin = User::factory()->create();
        $otherOrg->users()->attach($otherAdmin->id, ['status' => 'active', 'joined_at' => now()]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($otherOrg->id);
        $otherAdmin->assignRole('admin');
        Sanctum::actingAs($otherAdmin);
        $otherTicketId = $this->postJson('/api/tickets', [
            'subject' => 'Other org ticket',
            'customer_id' => $otherCustomer->id,
            'body' => 'Body.',
        ])->json('data.id');

        // Back to the original organization's admin.
        $this->actingAsRole('admin');

        $this->getJson("/api/tickets/{$otherTicketId}")->assertStatus(404);
    }

    public function test_posting_a_reply_sets_first_response_at_only_once(): void
    {
        $this->actingAsRole('admin');

        $ticketId = $this->postJson('/api/tickets', [
            'subject' => 'Need help',
            'customer_id' => $this->customer->id,
            'body' => 'Initial message.',
        ])->json('data.id');

        $this->postJson("/api/tickets/{$ticketId}/messages", [
            'type' => 'reply',
            'body' => 'First agent reply.',
        ])->assertCreated();

        $afterFirst = $this->getJson("/api/tickets/{$ticketId}")->json('data.first_response_at');
        $this->assertNotNull($afterFirst);

        $this->postJson("/api/tickets/{$ticketId}/messages", [
            'type' => 'reply',
            'body' => 'Second agent reply.',
        ])->assertCreated();

        $afterSecond = $this->getJson("/api/tickets/{$ticketId}")->json('data.first_response_at');
        $this->assertSame($afterFirst, $afterSecond);
    }
}
