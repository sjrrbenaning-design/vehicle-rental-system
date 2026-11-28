<?php

namespace App\Domain\Payments;

use App\Models\RentalContract;

/**
 * Common payment processor contract demonstrating Abstraction and Polymorphism.
 */
interface PaymentProcessorInterface
{
    /**
     * Validate method-specific inputs and process a payment for the given contract.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function process(RentalContract $contract, float $amount, array $metadata = []): PaymentResult;

    public function getMethodCode(): string;

    public function getMethodLabel(): string;
}
