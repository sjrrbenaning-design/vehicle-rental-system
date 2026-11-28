<?php

namespace App\Domain\Payments;

use App\Domain\Exceptions\DomainRuleException;

/**
 * Immutable payment outcome value object demonstrating Encapsulation.
 */
final class PaymentResult
{
    private readonly bool $success;

    private readonly string $referenceNumber;

    private readonly float $changeDue;

    private readonly string $message;

    public function __construct(
        bool $success,
        string $referenceNumber,
        float $changeDue = 0.0,
        string $message = '',
    ) {
        $trimmedReference = trim($referenceNumber);

        if ($success && $trimmedReference === '') {
            throw new DomainRuleException('A payment reference number is required for successful transactions.');
        }

        if ($changeDue < 0) {
            throw new DomainRuleException('Change due cannot be negative.');
        }

        $this->success = $success;
        $this->referenceNumber = $trimmedReference;
        $this->changeDue = round($changeDue, 2);
        $this->message = trim($message);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getReferenceNumber(): string
    {
        return $this->referenceNumber;
    }

    public function getChangeDue(): float
    {
        return $this->changeDue;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
