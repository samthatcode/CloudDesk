<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKnowledgeBaseCategoryRequest;
use App\Http\Requests\UpdateKnowledgeBaseCategoryRequest;
use App\Models\KnowledgeBaseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KnowledgeBaseCategoryController extends Controller
{
    public function listCategories(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('knowledge_base.view'), 403);

        $categories = KnowledgeBaseCategory::where('organization_id', $this->currentOrganization($request)->id)
            ->orderBy('order')
            ->get();

        return $this->respond($categories->map($this->formatCategory(...))->all());
    }

    public function createCategory(StoreKnowledgeBaseCategoryRequest $request): JsonResponse
    {
        $category = KnowledgeBaseCategory::create([
            ...$request->validated(),
            'organization_id' => $this->currentOrganization($request)->id,
            'order' => $request->validated('order', 0),
        ]);

        return $this->respond($this->formatCategory($category), 201);
    }

    public function updateCategory(UpdateKnowledgeBaseCategoryRequest $request, KnowledgeBaseCategory $knowledgeBaseCategory): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $knowledgeBaseCategory);

        $knowledgeBaseCategory->update($request->validated());

        return $this->respond($this->formatCategory($knowledgeBaseCategory));
    }

    public function deleteCategory(Request $request, KnowledgeBaseCategory $knowledgeBaseCategory): JsonResponse
    {
        abort_unless($request->user()->can('knowledge_base.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $knowledgeBaseCategory);

        $knowledgeBaseCategory->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, KnowledgeBaseCategory $category): void
    {
        if ($category->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Knowledge base category not found.');
        }
    }

    private function formatCategory(KnowledgeBaseCategory $category): array
    {
        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'slug' => $category->slug,
            'order' => $category->order,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
        ];
    }
}
