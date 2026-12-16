<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteMemberRequest;
use App\Mail\OrganizationInviteMail;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrganizationMemberController extends Controller
{
    public function listMembers(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('members.manage'), 403);

        $organization = $this->currentOrganization($request);

        $memberships = $organization->memberships()
            ->with(['user', 'invitedBy'])
            ->latest('created_at')
            ->get();

        return $this->respond($memberships->map($this->formatMembership(...))->all());
    }

    /**
     * Invite a user, by email, into the current organization with a given role. If no account
     * exists for that email yet, one is created with an unusable random password — the invitee
     * sets their own password when they register and accept the invite. The invitation token is
     * still returned in the response (and the frontend still shows a copyable link) even though
     * the invite is also emailed — a deliberate fallback, not a leftover, since there's no
     * guarantee the mail actually lands (dev SMTP catcher, spam filters, a typo'd address).
     */
    public function inviteMember(InviteMemberRequest $request): JsonResponse
    {
        $organization = $this->currentOrganization($request);

        $existing = OrganizationUser::where('organization_id', $organization->id)
            ->whereHas('user', fn ($q) => $q->where('email', $request->validated('email')))
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'email' => ['This person already has a pending invitation or membership in this organization.'],
            ]);
        }

        $user = User::firstOrCreate(
            ['email' => $request->validated('email')],
            [
                'name' => Str::before($request->validated('email'), '@'),
                'password' => Hash::make(Str::random(40)),
            ]
        );

        $membership = OrganizationUser::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => 'invited',
            'invitation_token' => Str::random(64),
            'invited_by' => $request->user()->id,
            'invited_at' => now(),
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($organization->id);
        $user->syncRoles([$request->validated('role')]);

        $membership->load(['user', 'invitedBy', 'organization']);
        $this->sendInviteMail($membership, $organization);

        return $this->respond($this->formatMembership($membership), 201);
    }

    /**
     * Public route (no auth:sanctum middleware — see routes/api.php): a logged-in user must match
     * the invited account exactly, but a logged-out visitor is allowed to set that account's
     * password right here and be logged in, since possessing this token is the same proof of
     * identity a password-reset link relies on. This also covers the brand-new-invitee case,
     * where `inviteMember` already created the account with an unusable random password — there
     * is no other way for that person to ever authenticate as it otherwise.
     */
    public function acceptInvite(Request $request, string $token): JsonResponse
    {
        $membership = OrganizationUser::where('invitation_token', $token)
            ->where('status', 'invited')
            ->first();

        if (! $membership) {
            throw new HttpException(404, 'This invitation is invalid or has already been used.');
        }

        $authenticatedUser = $request->user();

        if ($authenticatedUser) {
            if ($authenticatedUser->id !== $membership->user_id) {
                throw new HttpException(403, 'This invitation is not addressed to your account.');
            }
        } else {
            if (! $request->filled('password')) {
                return response()->json(['needs_password' => true, 'email' => $membership->user->email]);
            }

            $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

            $membership->user->update(['password' => $request->input('password')]);
            Auth::login($membership->user);
            $request->session()->regenerate();
        }

        $membership->update([
            'status' => 'active',
            'invitation_token' => null,
            'joined_at' => now(),
        ]);

        return $this->respond($this->formatMembership($membership->load(['user', 'invitedBy'])));
    }

    public function resendInvite(Request $request, OrganizationUser $membership): JsonResponse
    {
        abort_unless($request->user()->can('members.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $membership);

        if ($membership->status !== 'invited') {
            throw ValidationException::withMessages([
                'membership' => ['Only a pending invitation can be resent.'],
            ]);
        }

        $membership->update([
            'invitation_token' => Str::random(64),
            'invited_at' => now(),
        ]);

        $membership->load(['user', 'invitedBy', 'organization']);
        $this->sendInviteMail($membership, $membership->organization);

        return $this->respond($this->formatMembership($membership));
    }

    /**
     * Queued (OrganizationInviteMail implements ShouldQueue) — dispatch failing (redis
     * unreachable) must never break the invite itself, so this only logs rather than letting
     * the exception bubble into the response. The token/copy-link path above is the fallback
     * if the mail never actually gets delivered once queued.
     */
    private function sendInviteMail(OrganizationUser $membership, Organization $organization): void
    {
        $link = $organization->tenantUrl("/accept-invite/{$membership->invitation_token}");

        try {
            Mail::to($membership->user->email)->queue(new OrganizationInviteMail($membership, $link));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Revokes a pending invitation or removes an active member, and strips any role they held
     * in this organization.
     */
    public function removeMember(Request $request, OrganizationUser $membership): JsonResponse
    {
        abort_unless($request->user()->can('members.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $membership);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($membership->organization_id);
        $membership->user->syncRoles([]);

        $membership->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, OrganizationUser $membership): void
    {
        if ($membership->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Membership not found.');
        }
    }

    private function formatMembership(OrganizationUser $membership): array
    {
        return [
            'id' => $membership->id,
            'status' => $membership->status,
            'user' => [
                'id' => $membership->user->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
            ],
            'invitation_token' => $membership->invitation_token,
            'invited_by' => $membership->invitedBy ? [
                'id' => $membership->invitedBy->id,
                'name' => $membership->invitedBy->name,
            ] : null,
            'invited_at' => $membership->invited_at,
            'joined_at' => $membership->joined_at,
        ];
    }
}
