<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CategoryController extends Controller
{
    public function listCategories(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);

        $categories = $this->currentOrganization($request)->categories()->orderBy('order')->get();

        return $this->respond($categories->map($this->formatCategory(...))->all());
    }

    public function createCategory(StoreCategoryRequest $request): JsonResponse
    {
        // ->fresh() picks up the column default (order) the client didn't send, which the
        // in-memory model after create() wouldn't otherwise reflect in the response.
        $category = $this->currentOrganization($request)->categories()->create($request->validated())->fresh();

        return $this->respond($this->formatCategory($category), 201);
    }

    public function getCategory(Request $request, Category $category): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $category);

        return $this->respond($this->formatCategory($category));
    }

    public function updateCategory(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $category);

        $category->update($request->validated());

        return $this->respond($this->formatCategory($category));
    }

    public function deleteCategory(Request $request, Category $category): JsonResponse
    {
        abort_unless($request->user()->can('categories.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $category);

        $category->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, Category $category): void
    {
        if ($category->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Category not found.');
        }
    }

    private function formatCategory(Category $category): array
    {
        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'slug' => $category->slug,
            'color' => $category->color,
            'order' => $category->order,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
        ];
    }
}
