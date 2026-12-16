<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountPasswordRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Updating the authenticated user's own profile and password — deliberately separate from
 * OrganizationMemberController, since account identity (name/email/password) is not org-scoped,
 * unlike organization membership/role.
 */
class AccountController extends Controller
{
    public function updateAccount(UpdateAccountRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return $this->respond($this->formatUser($request->user()->fresh()));
    }

    public function updateAccountPassword(UpdateAccountPasswordRequest $request): JsonResponse
    {
        // The `hashed` cast on User::password hashes this automatically on save.
        $request->user()->update(['password' => $request->validated('password')]);

        return response()->json(['message' => 'Password updated.']);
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
        ];
    }
}
