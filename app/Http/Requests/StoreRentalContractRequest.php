<?php

namespace App\Http\Requests;

use App\Domain\Pricing\CorporateRatePolicy;
use App\Domain\Pricing\StandardDailyRatePolicy;
use App\Domain\Pricing\WeeklyDiscountRatePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRentalContractRequest extends FormRequest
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
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'start_date' => ['required', 'date'],
            'expected_return_date' => ['required', 'date', 'after:start_date'],
            'rate_policy_type' => [
                'nullable',
                'string',
                Rule::in([
                    'auto',
                    StandardDailyRatePolicy::CODE,
                    WeeklyDiscountRatePolicy::CODE,
                    CorporateRatePolicy::CODE,
                ]),
            ],
        ];
    }
}
