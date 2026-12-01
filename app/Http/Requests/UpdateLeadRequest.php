<?php

namespace App\Http\Requests;

use App\Enums\LeadStatus;

class UpdateLeadRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedStatuses = implode(',', array_column(LeadStatus::cases(), 'value'));

        return [
            'status' => "nullable|string|in:{$allowedStatuses}",
            'manager_id' => 'nullable|integer|exists:users,id',
            'message' => 'nullable|string|max:2000',
        ];
    }
}
