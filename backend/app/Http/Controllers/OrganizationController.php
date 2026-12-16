<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\JsonResponse;

/**
 * Platform-admin ("landlord") organization management — the only place a new tenant
 * gets created. Everything else in the app (SetOrganizationContext, login) only ever
 * reads organizations that already exist here.
 */
class OrganizationController extends Controller
{
    public function listOrganizations(): JsonResponse
    {
        $organizations = Organization::withCount('users')
            ->orderBy('name')
            ->get()
            ->map($this->formatOrganization(...));

        return response()->json(['data' => $organizations]);
    }

    /**
     * Creates the tenant shell and its admin/agent/viewer roles. Who actually runs it is
     * a separate step — invite the first admin via the existing members.invite flow once
     * the organization exists, same as inviting anyone else into it.
     */
    public function createOrganization(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = Organization::create($request->validated())->refresh()->loadCount('users');

        RolePermissionSeeder::createRolesForOrganization($organization);

        return response()->json(['data' => $this->formatOrganization($organization)], 201);
    }

    private function formatOrganization(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'domain' => $organization->domain,
            'status' => $organization->status,
            'timezone' => $organization->timezone,
            'members_count' => $organization->users_count ?? null,
            'created_at' => $organization->created_at,
        ];
    }
}
