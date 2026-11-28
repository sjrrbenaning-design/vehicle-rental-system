<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleCategoryRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:100', 'unique:vehicle_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_daily_rate' => ['required', 'numeric', 'min:1'],
            'late_fee_per_hour' => ['required', 'numeric', 'min:0'],
        ];
    }
}
