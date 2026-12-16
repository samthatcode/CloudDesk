<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TagController extends Controller
{
    public function listTags(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);

        $tags = $this->currentOrganization($request)->tags()->orderBy('name')->get();

        return $this->respond($tags->map($this->formatTag(...))->all());
    }

    public function createTag(StoreTagRequest $request): JsonResponse
    {
        // ->fresh() picks up the column default (color) the client didn't send, which the
        // in-memory model after create() wouldn't otherwise reflect in the response.
        $tag = $this->currentOrganization($request)->tags()->create($request->validated())->fresh();

        return $this->respond($this->formatTag($tag), 201);
    }

    public function updateTag(UpdateTagRequest $request, Tag $tag): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $tag);

        $tag->update($request->validated());

        return $this->respond($this->formatTag($tag));
    }

    public function deleteTag(Request $request, Tag $tag): JsonResponse
    {
        abort_unless($request->user()->can('tags.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $tag);

        $tag->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, Tag $tag): void
    {
        if ($tag->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Tag not found.');
        }
    }

    private function formatTag(Tag $tag): array
    {
        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'color' => $tag->color,
            'created_at' => $tag->created_at,
            'updated_at' => $tag->updated_at,
        ];
    }
}
