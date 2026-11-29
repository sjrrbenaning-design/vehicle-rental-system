<?php

namespace App\Http\Requests;

use App\Models\ReturnInspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_return_date' => ['required', 'date'],
            'return_odometer_km' => ['required', 'integer', 'min:0', 'max:99999999'],
            'fuel_level' => ['required', Rule::in(ReturnInspection::fuelLevels())],
            'condition_status' => ['required', Rule::in(ReturnInspection::conditionStatuses())],
            'damage_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'damage_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
