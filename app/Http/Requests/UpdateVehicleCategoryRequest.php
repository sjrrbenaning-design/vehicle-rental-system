<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $categoryId = $this->route('vehicle_category')?->id ?? $this->route('vehicle_category');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('vehicle_categories', 'name')->ignore($categoryId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_daily_rate' => ['required', 'numeric', 'min:1'],
            'late_fee_per_hour' => ['required', 'numeric', 'min:0'],
        ];
    }
}
