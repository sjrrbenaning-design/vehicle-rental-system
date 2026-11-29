<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && $user->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'unique:vehicle_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_daily_rate' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'late_fee_per_hour' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }
}
