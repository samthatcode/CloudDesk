<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
        Mail::fake();
    }

    private function tenantUrl(string $slug, string $path): string
    {
        return "http://{$slug}.cloud_desk.test{$path}";
    }

    public function test_requesting_a_login_link_never_reveals_whether_the_email_exists(): void
    {
        Organization::factory()->create(['slug' => 'acme']);

        $found = $this->postJson($this->tenantUrl('acme', '/api/portal/login'), ['email' => 'nobody@example.test']);

        $found->assertOk();
        Mail::assertNothingSent();
    }

    public function test_a_customer_can_verify_a_login_link_and_reach_their_own_tickets(): void
    {
        $organization = Organization::factory()->create(['slug' => 'acme']);
        $customer = Customer::factory()->create(['organization_id' => $organization->id]);

        $this->postJson($this->tenantUrl('acme', '/api/portal/login'), ['email' => $customer->email])->assertOk();

        $token = $customer->fresh()->login_token;
        $this->assertNotNull($token);

        $verify = $this->postJson($this->tenantUrl('acme', "/api/portal/verify/{$token}"));
        $verify->assertOk()->assertJsonPath('data.id', $customer->id);

        // The token is single-use — the same link must not work twice.
        $this->postJson($this->tenantUrl('acme', "/api/portal/verify/{$token}"))->assertStatus(404);

        $tickets = $this->getJson($this->tenantUrl('acme', '/api/portal/tickets'));
        $tickets->assertOk();
    }

    public function test_a_customer_cannot_see_another_customers_ticket_or_its_internal_notes(): void
    {
        $organization = Organization::factory()->create(['slug' => 'acme']);
        $me = Customer::factory()->create(['organization_id' => $organization->id]);
        $someoneElse = Customer::factory()->create(['organization_id' => $organization->id]);

        $myTicket = Ticket::factory()->create([
            'organization_id' => $organization->id,
            'number' => 1,
            'customer_id' => $me->id,
        ]);
        TicketMessage::factory()->create([
            'ticket_id' => $myTicket->id,
            'user_id' => null,
            'customer_id' => $me->id,
            'type' => 'reply',
        ]);
        TicketMessage::factory()->create([
            'ticket_id' => $myTicket->id,
            'customer_id' => null,
            'type' => 'internal_note',
            'body' => 'Agents only — never serialize this to a customer.',
        ]);

        $othersTicket = Ticket::factory()->create([
            'organization_id' => $organization->id,
            'number' => 2,
            'customer_id' => $someoneElse->id,
        ]);

        $this->postJson($this->tenantUrl('acme', '/api/portal/login'), ['email' => $me->email]);
        $token = $me->fresh()->login_token;
        $this->postJson($this->tenantUrl('acme', "/api/portal/verify/{$token}"));

        $own = $this->getJson($this->tenantUrl('acme', "/api/portal/tickets/{$myTicket->id}"));
        $own->assertOk();
        $bodies = collect($own->json('data.messages'))->pluck('body');
        $this->assertNotContains('Agents only — never serialize this to a customer.', $bodies);

        $this->getJson($this->tenantUrl('acme', "/api/portal/tickets/{$othersTicket->id}"))->assertStatus(404);
    }

    public function test_a_customer_from_one_organization_cannot_use_their_session_on_another_tenant_subdomain(): void
    {
        $acme = Organization::factory()->create(['slug' => 'acme']);
        Organization::factory()->create(['slug' => 'northwind']);
        $customer = Customer::factory()->create(['organization_id' => $acme->id]);

        $this->postJson($this->tenantUrl('acme', '/api/portal/login'), ['email' => $customer->email]);
        $token = $customer->fresh()->login_token;
        $this->postJson($this->tenantUrl('acme', "/api/portal/verify/{$token}"));

        $response = $this->getJson($this->tenantUrl('northwind', '/api/portal/me'));

        $response->assertStatus(403);
    }
}
