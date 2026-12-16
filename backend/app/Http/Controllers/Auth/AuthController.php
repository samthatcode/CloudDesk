<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Create a user account. Organization creation/invite acceptance is a separate
     * onboarding step, not part of registration itself.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->respond($this->formatUser($user), 201);
    }

    /**
     * Authenticate via the session ('web') guard, which is what makes the request
     * satisfy Sanctum's stateful SPA auth on subsequent requests.
     *
     * On a tenant subdomain, credentials valid for a different organization are rejected
     * here rather than left to fail on the next request — a clearer failure than
     * logging someone in only to 403 them on their very first follow-up call.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, remember: false)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        $tenant = Organization::resolveFromHost($request->getHost());

        if ($tenant) {
            $isMember = Auth::user()->organizations()
                ->wherePivot('status', 'active')
                ->where('organizations.id', $tenant->id)
                ->exists();

            if (! $isMember) {
                Auth::logout();

                throw ValidationException::withMessages([
                    'email' => ["Your account doesn't have access to {$tenant->name}."],
                ]);
            }
        }

        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->respond($this->formatUser($user->load('organizations')));
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * The authenticated user, their organization memberships, and (via
     * SetOrganizationContext) which one is currently active.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('organizations');
        $currentOrganization = $request->attributes->get('organization');

        return response()->json([
            'data' => $this->formatUser($user),
            'current_organization' => $currentOrganization ? $this->formatOrganization($currentOrganization) : null,
        ]);
    }

    /**
     * Switch the session's active organization. Only succeeds if the user is actually
     * an active member of the target organization — SetOrganizationContext re-validates
     * this on every subsequent request regardless.
     */
    public function switchOrganization(Request $request, Organization $organization): JsonResponse
    {
        $isMember = $request->user()->organizations()
            ->wherePivot('status', 'active')
            ->where('organizations.id', $organization->id)
            ->exists();

        if (! $isMember) {
            throw ValidationException::withMessages([
                'organization' => ['You are not an active member of this organization.'],
            ]);
        }

        $request->session()->put('current_organization_id', $organization->id);

        return response()->json(['current_organization' => $this->formatOrganization($organization)]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_path' => $user->avatar_path,
            'timezone' => $user->timezone,
            'locale' => $user->locale,
            'is_platform_admin' => $user->is_platform_admin,
            'organizations' => $user->relationLoaded('organizations')
                ? $user->organizations->map($this->formatOrganization(...))->all()
                : [],
        ];
    }

    private function formatOrganization(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'logo_path' => $organization->logo_path,
            'status' => $organization->status,
            'timezone' => $organization->timezone,
            'membership_status' => $organization->pivot->status ?? null,
        ];
    }
}
