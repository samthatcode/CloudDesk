<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKnowledgeBaseArticleRequest extends FormRequest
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

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', 'alpha_dash',
                Rule::unique('knowledge_base_articles', 'slug')->where('organization_id', $organizationId),
            ],
            'knowledge_base_category_id' => [
                'nullable',
                Rule::exists('knowledge_base_categories', 'id')->where('organization_id', $organizationId),
            ],
            'content' => ['required', 'string'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }
}
