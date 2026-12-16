<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;

    private Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orgA = Organization::factory()->create(['name' => 'Org A']);
        $this->orgB = Organization::factory()->create(['name' => 'Org B']);
    }

    public function test_tickets_are_scoped_to_their_organization(): void
    {
        $ticketA = Ticket::factory()->create([
            'organization_id' => $this->orgA->id,
            'number' => 1,
            'customer_id' => Customer::factory()->create(['organization_id' => $this->orgA->id])->id,
        ]);

        $ticketB = Ticket::factory()->create([
            'organization_id' => $this->orgB->id,
            'number' => 1,
            'customer_id' => Customer::factory()->create(['organization_id' => $this->orgB->id])->id,
        ]);

        $this->assertSame([$ticketA->id], $this->orgA->tickets()->pluck('id')->all());
        $this->assertSame([$ticketB->id], $this->orgB->tickets()->pluck('id')->all());
        $this->assertNotSame($ticketA->id, $ticketB->id);
    }

    public function test_ticket_numbers_can_repeat_across_organizations_but_not_within_one(): void
    {
        $customerA = Customer::factory()->create(['organization_id' => $this->orgA->id]);
        $customerB = Customer::factory()->create(['organization_id' => $this->orgB->id]);

        Ticket::factory()->create([
            'organization_id' => $this->orgA->id,
            'number' => 1,
            'customer_id' => $customerA->id,
        ]);

        // Same number, different organization: must succeed (composite unique constraint).
        Ticket::factory()->create([
            'organization_id' => $this->orgB->id,
            'number' => 1,
            'customer_id' => $customerB->id,
        ]);

        $this->assertSame(2, Ticket::where('number', 1)->count());

        // Same number, same organization: must fail.
        $this->expectException(QueryException::class);

        Ticket::factory()->create([
            'organization_id' => $this->orgA->id,
            'number' => 1,
            'customer_id' => $customerA->id,
        ]);
    }

    public function test_customer_email_can_repeat_across_organizations_but_not_within_one(): void
    {
        Customer::factory()->create([
            'organization_id' => $this->orgA->id,
            'email' => 'shared@example.test',
        ]);

        // Same email, different organization: must succeed.
        Customer::factory()->create([
            'organization_id' => $this->orgB->id,
            'email' => 'shared@example.test',
        ]);

        $this->assertSame(2, Customer::where('email', 'shared@example.test')->count());

        // Same email, same organization: must fail.
        $this->expectException(QueryException::class);

        Customer::factory()->create([
            'organization_id' => $this->orgA->id,
            'email' => 'shared@example.test',
        ]);
    }

    public function test_roles_and_permissions_do_not_leak_across_organizations(): void
    {
        $this->seed(RolePermissionSeeder::class);

        RolePermissionSeeder::createRolesForOrganization($this->orgA);
        RolePermissionSeeder::createRolesForOrganization($this->orgB);

        $user = User::factory()->create();

        $registrar = app(PermissionRegistrar::class);

        $registrar->setPermissionsTeamId($this->orgA->id);
        $user->fresh()->assignRole('admin');

        $registrar->setPermissionsTeamId($this->orgA->id);
        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertTrue($user->fresh()->can('tickets.delete'));

        $registrar->setPermissionsTeamId($this->orgB->id);
        $this->assertFalse($user->fresh()->hasRole('admin'));
        $this->assertFalse($user->fresh()->can('tickets.delete'));

        // The two organizations' "admin" roles must be distinct database rows.
        $roleIdsA = $this->orgA->fresh()->id;
        $adminRoleA = \Spatie\Permission\Models\Role::where('name', 'admin')
            ->where('organization_id', $this->orgA->id)->first();
        $adminRoleB = \Spatie\Permission\Models\Role::where('name', 'admin')
            ->where('organization_id', $this->orgB->id)->first();

        $this->assertNotNull($adminRoleA);
        $this->assertNotNull($adminRoleB);
        $this->assertNotSame($adminRoleA->id, $adminRoleB->id);
    }

    public function test_deleting_an_organization_cascades_its_tenant_data_only(): void
    {
        $customerA = Customer::factory()->create(['organization_id' => $this->orgA->id]);
        $customerB = Customer::factory()->create(['organization_id' => $this->orgB->id]);

        // Organization uses SoftDeletes, so a plain delete() would not cascade at the DB
        // level; force-delete it to assert the real cascade behavior the migrations configure.
        $this->orgA->forceDelete();

        $this->assertDatabaseMissing('customers', ['id' => $customerA->id]);
        $this->assertDatabaseHas('customers', ['id' => $customerB->id]);
    }
}
