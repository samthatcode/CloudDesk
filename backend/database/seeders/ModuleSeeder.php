<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Drives the workspace sidebar. Each section is a parent row (no route/permission
     * of its own); each child is a leaf link gated by a permission name from
     * RolePermissionSeeder::PERMISSIONS, or null for anything every org member sees.
     * The frontend asks GET /sidebar and renders exactly what comes back — nothing
     * about the menu is hardcoded in Vue.
     */
    public function run(): void
    {
        Module::query()->delete();

        $sections = [
            [
                'name' => 'Workspace',
                'order' => 1,
                'children' => [
                    ['name' => 'Dashboard', 'icon' => 'LayoutDashboard', 'route_name' => 'workspace-dashboard', 'permission' => null, 'order' => 1],
                    ['name' => 'Tickets', 'icon' => 'Ticket', 'route_name' => 'workspace-tickets', 'permission' => 'tickets.view', 'order' => 2],
                    ['name' => 'Customers', 'icon' => 'Users', 'route_name' => 'workspace-customers', 'permission' => 'customers.view', 'order' => 3],
                    ['name' => 'Knowledge Base', 'icon' => 'BookOpen', 'route_name' => 'workspace-knowledge-base', 'permission' => 'knowledge_base.view', 'order' => 4],
                ],
            ],
            [
                'name' => 'Manage',
                'order' => 2,
                'children' => [
                    ['name' => 'Departments', 'icon' => 'Building2', 'route_name' => 'workspace-departments', 'permission' => 'departments.manage', 'order' => 1],
                    ['name' => 'Categories', 'icon' => 'FolderTree', 'route_name' => 'workspace-categories', 'permission' => 'categories.manage', 'order' => 2],
                    ['name' => 'Tags', 'icon' => 'Tag', 'route_name' => 'workspace-tags', 'permission' => 'tags.manage', 'order' => 3],
                    ['name' => 'Members', 'icon' => 'UserPlus', 'route_name' => 'workspace-members', 'permission' => 'members.manage', 'order' => 4],
                    ['name' => 'Reports', 'icon' => 'BarChart3', 'route_name' => 'workspace-reports', 'permission' => 'reports.view', 'order' => 5],
                ],
            ],
            [
                'name' => 'Settings',
                'order' => 3,
                'children' => [
                    ['name' => 'Organization', 'icon' => 'Settings', 'route_name' => 'workspace-settings', 'permission' => 'settings.manage', 'order' => 1],
                ],
            ],
        ];

        foreach ($sections as $section) {
            $parent = Module::create([
                'name' => $section['name'],
                'order' => $section['order'],
            ]);

            foreach ($section['children'] as $child) {
                Module::create([...$child, 'parent_id' => $parent->id]);
            }
        }
    }
}
