<?php

namespace App\Domain\Payments;

use App\Domain\Exceptions\DomainRuleException;
use App\Models\Payment;
use App\Models\RentalContract;

/**
 * Bank transfer payment processor validating bank name and transfer reference number.
 */
class BankTransferPaymentProcessor implements PaymentProcessorInterface
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function process(RentalContract $contract, float $amount, array $metadata = []): PaymentResult
    {
        if ($amount <= 0) {
            throw new DomainRuleException('Bank transfer payment amount must be greater than zero.');
        }

        $bankName = trim((string) ($metadata['bank_name'] ?? ''));
        $transferReference = trim((string) ($metadata['transfer_reference'] ?? ''));

        if ($bankName === '') {
            throw new DomainRuleException('Bank name is required for bank transfer payments.');
        }

        if (mb_strlen($transferReference) < 5) {
            throw new DomainRuleException('Bank transfer reference number must be at least 5 characters.');
        }

        return new PaymentResult(
            success: true,
            referenceNumber: strtoupper($transferReference),
            changeDue: 0.0,
            message: sprintf('Bank transfer via %s recorded for %s.', $bankName, $contract->contract_code),
        );
    }

    public function getMethodCode(): string
    {
        return Payment::METHOD_BANK_TRANSFER;
    }

    public function getMethodLabel(): string
    {
        return 'Bank Transfer';
    }
}
