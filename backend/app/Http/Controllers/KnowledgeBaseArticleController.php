<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKnowledgeBaseArticleRequest;
use App\Http\Requests\UpdateKnowledgeBaseArticleRequest;
use App\Models\KnowledgeBaseArticle;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KnowledgeBaseArticleController extends Controller
{
    public function listArticles(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('knowledge_base.view'), 403);

        $articles = $this->currentOrganization($request)->knowledgeBaseArticles()
            ->with('author')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($articles->through($this->formatArticle(...))->toArray());
    }

    public function createArticle(StoreKnowledgeBaseArticleRequest $request): JsonResponse
    {
        $status = $request->validated('status', 'draft');

        $article = $this->currentOrganization($request)->knowledgeBaseArticles()->create([
            ...$request->validated(),
            'author_id' => $request->user()->id,
            'status' => $status,
            'is_public' => $request->validated('is_public', true),
            'views_count' => 0,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        return $this->respond($this->formatArticle($article->load('author')), 201);
    }

    public function getArticle(Request $request, KnowledgeBaseArticle $knowledgeBaseArticle): JsonResponse
    {
        abort_unless($request->user()->can('knowledge_base.view'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $knowledgeBaseArticle);

        $knowledgeBaseArticle->increment('views_count');

        return $this->respond($this->formatArticle($knowledgeBaseArticle->load('author')));
    }

    public function updateArticle(UpdateKnowledgeBaseArticleRequest $request, KnowledgeBaseArticle $knowledgeBaseArticle): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $knowledgeBaseArticle);

        $knowledgeBaseArticle->fill($request->validated());

        if ($knowledgeBaseArticle->isDirty('status') && $knowledgeBaseArticle->status === 'published') {
            $knowledgeBaseArticle->published_at ??= now();
        }

        $knowledgeBaseArticle->save();

        return $this->respond($this->formatArticle($knowledgeBaseArticle->load('author')));
    }

    public function deleteArticle(Request $request, KnowledgeBaseArticle $knowledgeBaseArticle): JsonResponse
    {
        abort_unless($request->user()->can('knowledge_base.manage'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $knowledgeBaseArticle);

        $knowledgeBaseArticle->delete();

        return response()->json(status: 204);
    }

    private function ensureBelongsToCurrentOrganization(Request $request, KnowledgeBaseArticle $article): void
    {
        if ($article->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Article not found.');
        }
    }

    private function formatArticle(KnowledgeBaseArticle $article): array
    {
        return [
            'id' => $article->id,
            'knowledge_base_category_id' => $article->knowledge_base_category_id,
            'title' => $article->title,
            'slug' => $article->slug,
            'content' => $article->content,
            'status' => $article->status,
            'is_public' => $article->is_public,
            'views_count' => $article->views_count,
            'author' => $article->relationLoaded('author') && $article->author
                ? $this->formatAuthor($article->author) : null,
            'published_at' => $article->published_at,
            'created_at' => $article->created_at,
            'updated_at' => $article->updated_at,
        ];
    }

    private function formatAuthor(User $author): array
    {
        return ['id' => $author->id, 'name' => $author->name];
    }
}
