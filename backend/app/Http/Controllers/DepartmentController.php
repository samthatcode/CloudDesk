<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DepartmentController extends Controller
{
    public function listDepartments(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);

        $departments = $this->currentOrganization($request)->departments()->orderBy('name')->get();

        return $this->respond($departments->map($this->formatDepartment(...))->all());
    }

    public function createDepartment(StoreDepartmentRequest $request): JsonResponse
    {
        // ->fresh() picks up column defaults (e.g. is_default) the client didn't send, which
        // the in-memory model after create() wouldn't otherwise reflect in the response.
        $department = $this->currentOrganization($request)->departments()->create($request->validated())->fresh();

        return $this->respond($this->formatDepartment($department), 201);
    }

    public function getDepartment(Request $request, Department $department): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $department);

        return $this->respond($this->formatDepartment($department));
    }

    public function updateDepartment(UpdateDepartmentRequest $request, Department $department): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $department);

        $department->update($request->validated());

        return $this->respond($this->formatDepartment($department));
    }

    public function deleteDepartment(Request $request, Department $department): JsonResponse
    {
        abort_unless($request->user()->can('departments.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $department);

        $department->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, Department $department): void
    {
        if ($department->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Department not found.');
        }
    }

    private function formatDepartment(Department $department): array
    {
        return [
            'id' => $department->id,
            'name' => $department->name,
            'description' => $department->description,
            'is_default' => $department->is_default,
            'created_at' => $department->created_at,
            'updated_at' => $department->updated_at,
        ];
    }
}
