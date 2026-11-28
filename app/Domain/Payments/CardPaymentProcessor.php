<?php

namespace App\Domain\Payments;

use App\Domain\Exceptions\DomainRuleException;
use App\Models\Payment;
use App\Models\RentalContract;

/**
 * Card payment processor validating last-4 card digits and terminal approval code.
 */
class CardPaymentProcessor implements PaymentProcessorInterface
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function process(RentalContract $contract, float $amount, array $metadata = []): PaymentResult
    {
        if ($amount <= 0) {
            throw new DomainRuleException('Card payment amount must be greater than zero.');
        }

        $lastFour = trim((string) ($metadata['card_last_four'] ?? ''));
        $approvalCode = trim((string) ($metadata['approval_code'] ?? ''));

        if (preg_match('/^\d{4}$/', $lastFour) !== 1) {
            throw new DomainRuleException('Card last 4 digits must contain exactly 4 numeric digits.');
        }

        if (mb_strlen($approvalCode) < 4) {
            throw new DomainRuleException('Terminal approval code must be at least 4 characters.');
        }

        $reference = sprintf('CARD-%s-%s', $lastFour, strtoupper($approvalCode));

        return new PaymentResult(
            success: true,
            referenceNumber: $reference,
            changeDue: 0.0,
            message: sprintf('Card payment (*%s) approved for %s.', $lastFour, $contract->contract_code),
        );
    }

    public function getMethodCode(): string
    {
        return Payment::METHOD_CARD;
    }

    public function getMethodLabel(): string
    {
        return 'Card (Credit / Debit)';
    }
}
