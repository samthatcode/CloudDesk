<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKnowledgeBaseArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('knowledge_base.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organizationId = $this->attributes->get('organization')->id;
        $articleId = $this->route('knowledge_base_article')->id;

        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255', 'alpha_dash',
                Rule::unique('knowledge_base_articles', 'slug')->where('organization_id', $organizationId)->ignore($articleId),
            ],
            'knowledge_base_category_id' => [
                'sometimes', 'nullable',
                Rule::exists('knowledge_base_categories', 'id')->where('organization_id', $organizationId),
            ],
            'content' => ['sometimes', 'string'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }
}
