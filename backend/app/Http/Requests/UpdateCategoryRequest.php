<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organizationId = $this->attributes->get('organization')->id;
        $categoryId = $this->route('category')->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255', 'alpha_dash',
                Rule::unique('categories', 'slug')->where('organization_id', $organizationId)->ignore($categoryId),
            ],
            'parent_id' => [
                'sometimes', 'nullable',
                Rule::exists('categories', 'id')->where('organization_id', $organizationId),
                function ($attribute, $value, $fail) use ($categoryId) {
                    if ($value == $categoryId) {
                        $fail('A category cannot be its own parent.');
                    }
                },
            ],
            'color' => ['sometimes', 'nullable', 'string', 'max:7'],
            'order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
