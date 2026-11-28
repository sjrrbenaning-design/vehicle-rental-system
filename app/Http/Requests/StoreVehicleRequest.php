<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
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
            'category_id' => ['required', 'exists:vehicle_categories,id'],
            'plate_number' => ['required', 'string', 'max:25', 'unique:vehicles,plate_number'],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 2)],
            'daily_rate' => ['required', 'numeric', 'min:1'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in([Vehicle::STATUS_AVAILABLE, Vehicle::STATUS_MAINTENANCE, Vehicle::STATUS_RETIRED])],
        ];
    }
}
