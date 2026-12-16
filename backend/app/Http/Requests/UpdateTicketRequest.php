<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (! $this->user()->can('tickets.update')) {
            return false;
        }

        // Reassignment is gated by a separate, narrower permission than general edits.
        return ! $this->has('assigned_to') || $this->user()->can('tickets.assign');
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
            'subject' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'department_id' => [
                'sometimes', 'nullable',
                Rule::exists('departments', 'id')->where('organization_id', $organizationId),
            ],
            'category_id' => [
                'sometimes', 'nullable',
                Rule::exists('categories', 'id')->where('organization_id', $organizationId),
            ],
            'assigned_to' => [
                'sometimes', 'nullable',
                Rule::exists('organization_user', 'user_id')->where('organization_id', $organizationId),
            ],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => [Rule::exists('tags', 'id')->where('organization_id', $organizationId)],
        ];
    }
}
