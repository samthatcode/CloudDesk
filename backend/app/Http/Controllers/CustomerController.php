<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CustomerController extends Controller
{
    public function listCustomers(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('customers.view'), 403);

        $customers = $this->currentOrganization($request)->customers()
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search');
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($customers->through($this->formatCustomer(...))->toArray());
    }

    public function createCustomer(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->currentOrganization($request)->customers()->create($request->validated());

        return $this->respond($this->formatCustomer($customer), 201);
    }

    public function getCustomer(Request $request, Customer $customer): JsonResponse
    {
        abort_unless($request->user()->can('customers.view'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $customer);

        return $this->respond($this->formatCustomer($customer));
    }

    public function updateCustomer(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $customer);

        $customer->update($request->validated());

        return $this->respond($this->formatCustomer($customer));
    }

    public function deleteCustomer(Request $request, Customer $customer): JsonResponse
    {
        abort_unless($request->user()->can('customers.delete'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $customer);

        $customer->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, Customer $customer): void
    {
        if ($customer->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Customer not found.');
        }
    }

    private function formatCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'company' => $customer->company,
            'created_at' => $customer->created_at,
            'updated_at' => $customer->updated_at,
        ];
    }
}
