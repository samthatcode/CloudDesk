<?php

namespace App\Http\Controllers;

use App\Mail\CustomerLoginLinkMail;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class PortalAuthController extends Controller
{
    /**
     * Always responds the same way regardless of whether the email matched a customer — telling
     * an anonymous visitor "no account with that email" would let them probe who is and isn't a
     * customer of this organization.
     */
    public function requestLink(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $organization = $this->currentOrganization($request);

        $customer = Customer::where(['organization_id'=> $organization->id, 'email' => $request->string('email')])->first();

        if ($customer) {
            $customer->login_token = Str::random(64);
            $customer->login_token_expires_at = now()->addMinutes(15);
            $customer->save();

            $link = $organization->tenantUrl("/portal/verify/{$customer->login_token}");

            try {
                Mail::to($customer->email)->queue(new CustomerLoginLinkMail($customer, $link));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'message' => "If that email has a support account with {$organization->name}, we've sent a sign-in link.",
        ]);
    }

    /**
     * Single-use, short-lived, and scoped to this organization — a login link minted on one
     * tenant's subdomain can't be replayed against another's, since the token lookup is already
     * filtered to the host-resolved organization.
     */
    public function verify(Request $request, string $token): JsonResponse
    {
        $organization = $this->currentOrganization($request);

        $customer = Customer::where('organization_id', $organization->id)
            ->where('login_token', $token)
            ->where('login_token_expires_at', '>', now())
            ->first();

        if (! $customer) {
            throw new HttpException(404, 'This sign-in link is invalid or has expired.');
        }

        $customer->login_token = null;
        $customer->login_token_expires_at = null;
        $customer->save();

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return $this->respond($this->formatCustomer($customer));
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->respond($this->formatCustomer($request->user('customer')));
    }

    private function formatCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'company' => $customer->company,
        ];
    }
}
