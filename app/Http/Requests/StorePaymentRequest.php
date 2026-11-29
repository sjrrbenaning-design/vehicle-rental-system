<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
            'payment_method' => ['required', Rule::in(Payment::methods())],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999.99'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'transfer_reference' => ['nullable', 'string', 'max:100'],
            'card_last_four' => ['nullable', 'string', 'max:10'],
            'approval_code' => ['nullable', 'string', 'max:50'],
        ];
    }
}
