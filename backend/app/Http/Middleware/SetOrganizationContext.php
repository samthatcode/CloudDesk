<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Resolves the authenticated user's "current organization" for this request, verifies they
 * are actually an active member of it (never trusts a client-supplied org id blindly), and
 * sets Spatie's permissions team id accordingly so role/permission checks are scoped
 * correctly. Org-scoped controllers read the resolved organization via
 * `$request->attributes->get('organization')`.
 *
 * A tenant subdomain is authoritative over the session when present (the landlord/tenant
 * login model): visiting acme.<central domain> always means "I'm acting as Acme," even if
 * the session remembers a different organization from a previous visit to the central
 * domain. Off the central domain (or on one of its reserved labels — app/api/www), the
 * session-based pick from before this feature existed is still used unchanged.
 */
class SetOrganizationContext
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $activeMemberships = $user->organizations()->wherePivot('status', 'active');

        $tenant = Organization::resolveFromHost($request->getHost());

        if ($tenant) {
            $isMember = (clone $activeMemberships)->where('organizations.id', $tenant->id)->exists();

            if (! $isMember) {
                throw new HttpException(403, "You are not a member of {$tenant->name}.");
            }

            $this->applyOrganization($request, $tenant);

            return $next($request);
        }

        $requestedId = $request->session()->get('current_organization_id');

        $organization = (clone $activeMemberships)
            ->when($requestedId, fn ($query) => $query->where('organizations.id', $requestedId))
            ->first() ?? $activeMemberships->first();

        if ($organization) {
            $this->applyOrganization($request, $organization);
        }

        return $next($request);
    }

    private function applyOrganization(Request $request, Organization $organization): void
    {
        $request->session()->put('current_organization_id', $organization->id);
        $request->attributes->set('organization', $organization);
        app(PermissionRegistrar::class)->setPermissionsTeamId($organization->id);
    }
}
