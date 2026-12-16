<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagRequest extends FormRequest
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

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('tags', 'name')->where('organization_id', $organizationId),
            ],
            'color' => ['nullable', 'string', 'max:7'],
        ];
    }
}
