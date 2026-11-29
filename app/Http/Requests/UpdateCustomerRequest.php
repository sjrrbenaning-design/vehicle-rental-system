<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && ($user->isAdmin() || $user->isStaff());
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('license_number')) {
            $normalized['license_number'] = strtoupper(trim((string) $this->input('license_number')));
        }

        if ($this->has('email')) {
            $normalized['email'] = strtolower(trim((string) $this->input('email')));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $customerId = $this->route('customer')?->id ?? $this->route('customer');

        return [
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customerId)],
            'phone' => ['required', 'string', 'max:40'],
            'license_number' => ['required', 'string', 'max:60', Rule::unique('customers', 'license_number')->ignore($customerId)],
            'license_expiry' => ['required', 'date'],
            'customer_type' => ['required', Rule::in(Customer::types())],
            'is_blacklisted' => ['sometimes', 'boolean'],
        ];
    }
}
