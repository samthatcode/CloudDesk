<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Landlord-level overview and platform-admin management — distinct from
 * OrganizationController, which creates/lists the tenants themselves.
 */
class PlatformAdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $recentOrganizations = Organization::withCount('users')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'status' => $organization->status,
                'members_count' => $organization->users_count,
                'created_at' => $organization->created_at,
            ]);

        return response()->json(['data' => [
            'organizations_count' => Organization::count(),
            'active_organizations_count' => Organization::where('status', 'active')->count(),
            'tickets_count' => Ticket::count(),
            'platform_admins_count' => User::where('is_platform_admin', true)->count(),
            'recent_organizations' => $recentOrganizations,
        ]]);
    }

    public function listUsers(): JsonResponse
    {
        $users = User::where('is_platform_admin', true)
            ->orderBy('name')
            ->get()
            ->map($this->formatUser(...));

        return response()->json(['data' => $users]);
    }

    public function promoteUser(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->string('email'))->first();

        if (! $user) {
            throw new HttpException(404, 'No user with that email exists yet — they need an account first.');
        }

        $user->update(['is_platform_admin' => true]);

        return response()->json(['data' => $this->formatUser($user)], 201);
    }

    public function revokeUser(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            throw new HttpException(422, 'You cannot revoke your own platform admin access.');
        }

        $user->update(['is_platform_admin' => false]);

        return response()->json(['data' => $this->formatUser($user)]);
    }

    public function settings(): JsonResponse
    {
        return response()->json(['data' => [
            'app_name' => config('app.name'),
            'app_env' => config('app.env'),
            'central_domain' => config('app.central_domain'),
            'frontend_url' => config('app.frontend_url'),
            'mail_driver' => config('mail.default'),
            'queue_connection' => config('queue.default'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ]]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at,
        ];
    }
}
