<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Department;
use App\Models\KnowledgeBaseArticle;
use App\Models\KnowledgeBaseCategory;
use App\Models\Organization;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class OrganizationSeeder extends Seeder
{
    /**
     * Every seeded human logs in with this password, so the sidebar/permission
     * behaviour can be checked for real in a browser under each role.
     */
    private const SEED_PASSWORD = 'password';

    /**
     * Named individuals per organization (not Faker output) so logins are
     * recognizable while testing, and each org gets its own admin/agents/viewer
     * mix to demonstrate real multi-tenancy — the same roster shape, isolated
     * per organization, with no user belonging to more than one.
     *
     * @var array<string, array{domain: string, roster: list<array{name: string, role: string}>}>
     */
    private const ORGANIZATIONS = [
        'Acme Logistics' => [
            'domain' => 'acmelogistics.test',
            'roster' => [
                ['name' => 'Sarah Chen', 'role' => 'admin'],
                ['name' => 'Marcus Webb', 'role' => 'agent'],
                ['name' => 'Priya Patel', 'role' => 'agent'],
                ['name' => 'Diego Ramirez', 'role' => 'agent'],
                ['name' => 'Amara Okafor', 'role' => 'agent'],
                ['name' => 'Liam Sullivan', 'role' => 'viewer'],
                ['name' => 'Noor Haddad', 'role' => 'viewer'],
            ],
        ],
        'Northwind Retail' => [
            'domain' => 'northwindretail.test',
            'roster' => [
                ['name' => 'Elena Vasquez', 'role' => 'admin'],
                ['name' => 'Jordan Kim', 'role' => 'agent'],
                ['name' => 'Fatima Al-Sayed', 'role' => 'agent'],
                ['name' => 'Tobias Berg', 'role' => 'agent'],
                ['name' => 'Grace Mwangi', 'role' => 'agent'],
                ['name' => 'Ethan Brooks', 'role' => 'viewer'],
                ['name' => 'Simone Laurent', 'role' => 'viewer'],
            ],
        ],
    ];

    /**
     * Seed two organizations end-to-end, proving tenant isolation holds across every
     * org-scoped table (members/roles, departments, customers, categories, tags,
     * tickets + messages, knowledge base).
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        foreach (self::ORGANIZATIONS as $name => $config) {
            $this->seedOrganization($name, $config['domain'], $config['roster']);
        }
    }

    /**
     * @param  list<array{name: string, role: string}>  $roster
     */
    private function seedOrganization(string $name, string $domain, array $roster): void
    {
        $organization = Organization::factory()->create([
            'name' => $name,
            'slug' => Str::slug($name),
            'domain' => $domain,
        ]);

        RolePermissionSeeder::createRolesForOrganization($organization);

        $departments = collect(['Support', 'Billing', 'Technical'])->map(
            fn (string $deptName, int $index) => Department::factory()->create([
                'organization_id' => $organization->id,
                'name' => $deptName,
                'is_default' => $index === 0,
            ])
        );

        $categories = collect(['Technical Issue', 'Billing Question', 'Feature Request', 'General Inquiry'])
            ->map(fn (string $catName) => Category::factory()->create([
                'organization_id' => $organization->id,
                'name' => $catName,
                'slug' => Str::slug($catName),
            ]));

        $tags = collect(['urgent', 'bug', 'vip', 'follow-up'])->map(
            fn (string $tagName) => Tag::factory()->create([
                'organization_id' => $organization->id,
                'name' => $tagName,
            ])
        );

        $users = $this->seedUsers($organization, $domain, $roster);
        $admin = $users->firstWhere('role', 'admin');
        $agents = $users->where('role', 'agent')->values();

        $departments->first()->agents()->attach($agents->pluck('id'));

        $customers = Customer::factory(8)->create(['organization_id' => $organization->id]);

        $customers->each(function (Customer $customer, int $index) use (
            $organization, $departments, $categories, $tags, $agents
        ) {
            $assignedAgent = $agents->isNotEmpty() ? $agents[$index % $agents->count()] : null;

            $ticket = Ticket::factory()->create([
                'organization_id' => $organization->id,
                'number' => $organization->allocateNextTicketNumber(),
                'customer_id' => $customer->id,
                'department_id' => $departments->random()->id,
                'category_id' => $categories->random()->id,
                'assigned_to' => $index % 2 === 0 ? $assignedAgent?->id : null,
            ]);

            $ticket->tags()->attach($tags->random(rand(1, 2))->pluck('id'));

            TicketMessage::factory()->create([
                'ticket_id' => $ticket->id,
                'customer_id' => $customer->id,
                'user_id' => null,
                'type' => 'reply',
            ]);

            TicketMessage::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $assignedAgent?->id ?? $agents->first()?->id,
                'customer_id' => null,
                'type' => 'reply',
            ]);

            TicketMessage::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $assignedAgent?->id ?? $agents->first()?->id,
                'customer_id' => null,
                'type' => 'internal_note',
                'body' => 'Internal note: '.fake()->sentence(),
            ]);
        });

        $kbCategory = KnowledgeBaseCategory::create([
            'organization_id' => $organization->id,
            'name' => 'Getting Started',
            'slug' => 'getting-started',
            'order' => 0,
        ]);

        KnowledgeBaseArticle::create([
            'organization_id' => $organization->id,
            'knowledge_base_category_id' => $kbCategory->id,
            'author_id' => $admin->id,
            'title' => "Welcome to {$name} Support",
            'slug' => Str::slug("welcome-to-{$name}-support"),
            'content' => fake()->paragraphs(3, true),
            'status' => 'published',
            'is_public' => true,
            'published_at' => Carbon::now(),
        ]);
    }

    /**
     * Create and attach every named person on the roster, assigning each the
     * Spatie role matching their job within this organization's team scope.
     *
     * @param  list<array{name: string, role: string}>  $roster
     * @return Collection<int, User>
     */
    private function seedUsers(Organization $organization, string $domain, array $roster): Collection
    {
        $users = collect($roster)->map(function (array $person) use ($organization, $domain) {
            [$first, $last] = array_pad(explode(' ', $person['name'], 2), 2, '');
            $local = Str::slug($first).'.'.Str::slug($last);

            $user = User::create([
                'name' => $person['name'],
                'email' => "{$local}@{$domain}",
                'password' => self::SEED_PASSWORD,
            ]);

            $organization->users()->attach($user->id, [
                'status' => 'active',
                'joined_at' => Carbon::now(),
            ]);

            return (object) ['user' => $user, 'role' => $person['role']];
        });

        app(PermissionRegistrar::class)->setPermissionsTeamId($organization->id);
        $users->each(fn (object $entry) => $entry->user->assignRole($entry->role));
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        return $users->map(fn (object $entry) => tap($entry->user, fn (User $user) => $user->role = $entry->role));
    }
}
