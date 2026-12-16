<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrganizationSettingsRequest;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationSettingsController extends Controller
{
    public function getSettings(Request $request): JsonResponse
    {
        return $this->respond($this->formatOrganization($this->currentOrganization($request)));
    }

    public function updateSettings(UpdateOrganizationSettingsRequest $request): JsonResponse
    {
        $organization = $this->currentOrganization($request);
        $organization->update($request->validated());

        return $this->respond($this->formatOrganization($organization->fresh()));
    }

    private function formatOrganization(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'domain' => $organization->domain,
            'timezone' => $organization->timezone,
            'status' => $organization->status,
            'created_at' => $organization->created_at,
        ];
    }
}
