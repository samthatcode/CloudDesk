<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKnowledgeBaseCategoryRequest extends FormRequest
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
        $categoryId = $this->route('knowledge_base_category')->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255', 'alpha_dash',
                Rule::unique('knowledge_base_categories', 'slug')->where('organization_id', $organizationId)->ignore($categoryId),
            ],
            'parent_id' => [
                'sometimes', 'nullable',
                Rule::exists('knowledge_base_categories', 'id')->where('organization_id', $organizationId),
            ],
            'order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
