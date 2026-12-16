<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('tags.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organizationId = $this->attributes->get('organization')->id;
        $tagId = $this->route('tag')->id;

        return [
            'name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('tags', 'name')->where('organization_id', $organizationId)->ignore($tagId),
            ],
            'color' => ['sometimes', 'nullable', 'string', 'max:7'],
        ];
    }
}
