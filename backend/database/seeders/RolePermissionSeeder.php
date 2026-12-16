<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permissions are global (not team-scoped); only roles are scoped per organization.
     *
     * @var list<string>
     */
    public const PERMISSIONS = [
        'tickets.view', 'tickets.create', 'tickets.update', 'tickets.delete', 'tickets.assign',
        'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        'departments.manage',
        'categories.manage',
        'tags.manage',
        'knowledge_base.view', 'knowledge_base.manage',
        'members.manage',
        'settings.manage',
        'reports.view',
    ];

    /**
     * Permission sets per role name, applied within each organization's team scope.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'admin' => self::PERMISSIONS,
        'agent' => [
            'tickets.view', 'tickets.create', 'tickets.update', 'tickets.assign',
            'customers.view', 'customers.create', 'customers.update',
            'knowledge_base.view', 'knowledge_base.manage',
            'reports.view',
        ],
        'viewer' => [
            'tickets.view',
            'customers.view',
            'knowledge_base.view',
            'reports.view',
        ],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // DatabaseSeeder uses WithoutModelEvents, which silently disables the
        // save-event listeners Spatie relies on to bust its permission cache.
        // Clear it explicitly so syncPermissions() below sees what we just created.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Create the standard admin/agent/viewer roles scoped to one organization's team id.
     */
    public static function createRolesForOrganization(Organization $organization): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($organization->id);

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $registrar->setPermissionsTeamId($previousTeamId);
    }
}
