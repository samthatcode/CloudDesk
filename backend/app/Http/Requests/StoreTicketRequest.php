<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('tickets.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organizationId = $this->attributes->get('organization')->id;

        return [
            'subject' => ['required', 'string', 'max:255'],
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where('organization_id', $organizationId),
            ],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('organization_id', $organizationId),
            ],
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('organization_id', $organizationId),
            ],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'source' => ['nullable', Rule::in(['portal', 'email', 'api'])],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => [Rule::exists('tags', 'id')->where('organization_id', $organizationId)],
            'body' => ['required', 'string'],
        ];
    }
}
