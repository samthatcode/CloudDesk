<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

abstract class Controller
{
    /**
     * The organization SetOrganizationContext resolved for this request. Every org-scoped
     * controller reads it from here rather than re-deriving it, so "no current organization"
     * is handled in exactly one place.
     */
    protected function currentOrganization(Request $request): Organization
    {
        $organization = $request->attributes->get('organization');

        if (! $organization) {
            throw new HttpException(409, 'You must belong to an organization to do this.');
        }

        return $organization;
    }

    /**
     * Wrap a single record's plain array in the `{"data": ...}` envelope every endpoint uses.
     */
    protected function respond(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }
}
