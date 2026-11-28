<?php

namespace App\Domain\Payments;

use App\Domain\Exceptions\DomainRuleException;
use App\Models\Payment;
use App\Models\RentalContract;
use Illuminate\Support\Str;

/**
 * Cash payment processor validating tendered cash and computing change due.
 */
class CashPaymentProcessor implements PaymentProcessorInterface
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function process(RentalContract $contract, float $amount, array $metadata = []): PaymentResult
    {
        if ($amount <= 0) {
            throw new DomainRuleException('Cash payment amount must be greater than zero.');
        }

        if (! isset($metadata['cash_tendered']) || ! is_numeric($metadata['cash_tendered'])) {
            throw new DomainRuleException('Tendered cash amount is required for cash payments.');
        }

        $cashTendered = round((float) $metadata['cash_tendered'], 2);
        $roundedAmount = round($amount, 2);

        if ($cashTendered < $roundedAmount) {
            throw new DomainRuleException(
                sprintf('Tendered cash (PHP %.2f) is less than the payment amount (PHP %.2f).', $cashTendered, $roundedAmount)
            );
        }

        $changeDue = round($cashTendered - $roundedAmount, 2);
        $reference = 'CASH-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));

        return new PaymentResult(
            success: true,
            referenceNumber: $reference,
            changeDue: $changeDue,
            message: sprintf('Cash payment accepted for %s.', $contract->contract_code),
        );
    }

    public function getMethodCode(): string
    {
        return Payment::METHOD_CASH;
    }

    public function getMethodLabel(): string
    {
        return 'Cash';
    }
}
