<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The customer portal only exists on a tenant subdomain — there is no "central domain" customer
 * login, unlike staff (who can fall back to session-based org picking). Resolves the tenant for
 * every portal route (public ones need it too, to know which organization's customers to search
 * by email) and, once a customer is authenticated, rejects one whose own organization doesn't
 * match it rather than silently leaking them into a different tenant's data.
 */
class EnsureCustomerPortalTenant
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Organization::resolveFromHost($request->getHost());

        if (! $tenant) {
            throw new HttpException(404, 'Not found.');
        }

        $request->attributes->set('organization', $tenant);

        $customer = $request->user('customer');

        if ($customer && $customer->organization_id !== $tenant->id) {
            throw new HttpException(403, 'This account does not belong to this organization.');
        }

        return $next($request);
    }
}
