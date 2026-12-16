<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class NavigationController extends Controller
{
    /**
     * The sidebar tree, pruned to what this user can actually use. A section with
     * no visible children is dropped entirely, so nobody sees a menu heading that
     * leads nowhere.
     */
    public function sidebar(Request $request): JsonResponse
    {
        $permissions = $request->user()->getAllPermissions()->pluck('name')->all();

        $tree = Module::with('children')
            ->whereNull('parent_id')
            ->orderBy('order')
            ->get()
            ->map(fn (Module $module) => $this->buildNode($module, $permissions))
            ->filter()
            ->values();

        return response()->json(['data' => $tree]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function buildNode(Module $module, array $permissions): ?array
    {
        /** @var Collection<int, array<string, mixed>> $children */
        $children = $module->children
            ->map(fn (Module $child) => $this->buildNode($child, $permissions))
            ->filter()
            ->values();

        if ($module->children->isNotEmpty()) {
            if ($children->isEmpty()) {
                return null;
            }
        } elseif ($module->permission !== null && ! in_array($module->permission, $permissions, true)) {
            return null;
        }

        return [
            'id' => $module->id,
            'label' => $module->name,
            'icon' => $module->icon,
            'route_name' => $module->route_name,
            'children' => $children->all(),
        ];
    }
}
