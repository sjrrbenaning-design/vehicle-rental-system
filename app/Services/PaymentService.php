<?php

namespace App\Services;

use App\Domain\Exceptions\DomainRuleException;
use App\Domain\Payments\PaymentProcessorInterface;
use App\Domain\Payments\PaymentResult;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Dispatches payments polymorphically to registered PaymentProcessorInterface
 * implementations, enforces overpayment guards, and settles returned contracts.
 */
class PaymentService
{
    /**
     * @var array<string, PaymentProcessorInterface>
     */
    private array $processors = [];

    private ?PaymentResult $lastResult = null;

    /**
     * @param  iterable<PaymentProcessorInterface>  $processors
     */
    public function __construct(
        private readonly AuditService $auditService,
        iterable $processors = [],
    ) {
        foreach ($processors as $processor) {
            $this->registerProcessor($processor);
        }
    }

    public function registerProcessor(PaymentProcessorInterface $processor): void
    {
        $this->processors[$processor->getMethodCode()] = $processor;
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableMethods(): array
    {
        $methods = [];

        foreach ($this->processors as $code => $processor) {
            $methods[$code] = $processor->getMethodLabel();
        }

        return $methods;
    }

    public function getLastResult(): ?PaymentResult
    {
        return $this->lastResult;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function recordPayment(
        RentalContract $contract,
        string $method,
        float $amount,
        array $metadata,
        User $actor,
    ): Payment {
        $this->lastResult = null;

        return DB::transaction(function () use ($contract, $method, $amount, $metadata, $actor): Payment {
            /** @var RentalContract $lockedContract */
            $lockedContract = RentalContract::query()->lockForUpdate()->findOrFail($contract->id);

            if (! $actor->isActive()) {
                throw new DomainRuleException('Inactive user accounts cannot record payments.');
            }

            if ($lockedContract->status === RentalContract::STATUS_CANCELLED) {
                throw new DomainRuleException(
                    sprintf('Cannot record a payment for cancelled contract %s.', $lockedContract->contract_code)
                );
            }

            if ($lockedContract->status === RentalContract::STATUS_COMPLETED) {
                throw new DomainRuleException(
                    sprintf('Contract %s is already fully paid and completed.', $lockedContract->contract_code)
                );
            }

            $roundedAmount = round($amount, 2);

            if ($roundedAmount <= 0) {
                throw new DomainRuleException('Payment amount must be greater than zero.');
            }

            $remainingBalance = $lockedContract->getRemainingBalance();

            if ($remainingBalance <= 0.009) {
                throw new DomainRuleException(
                    sprintf('Contract %s has no remaining unpaid balance.', $lockedContract->contract_code)
                );
            }

            if ($roundedAmount - $remainingBalance > 0.009) {
                throw new DomainRuleException(
                    sprintf(
                        'Payment amount (PHP %.2f) exceeds the remaining balance of PHP %.2f for contract %s.',
                        $roundedAmount,
                        $remainingBalance,
                        $lockedContract->contract_code,
                    )
                );
            }

            if (! isset($this->processors[$method])) {
                throw new DomainRuleException(sprintf('Unsupported payment method "%s".', $method));
            }

            $processor = $this->processors[$method];
            $result = $processor->process($lockedContract, $roundedAmount, $metadata);

            if (! $result->isSuccess()) {
                throw new DomainRuleException(
                    $result->getMessage() !== '' ? $result->getMessage() : 'Payment processing failed.'
                );
            }

            $this->lastResult = $result;

            $payment = Payment::query()->create([
                'rental_contract_id' => $lockedContract->id,
                'recorded_by_user_id' => $actor->id,
                'amount' => $roundedAmount,
                'payment_method' => $processor->getMethodCode(),
                'reference_number' => $result->getReferenceNumber(),
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $this->auditService->log(
                $actor,
                'payment.recorded',
                'Payment',
                $payment->id,
                null,
                [
                    'contract_code' => $lockedContract->contract_code,
                    'amount' => (float) $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'reference_number' => $payment->reference_number,
                    'change_due' => $result->getChangeDue(),
                ],
            );

            if ($lockedContract->status === RentalContract::STATUS_RETURNED && $lockedContract->getRemainingBalance() <= 0.009) {
                $oldStatus = $lockedContract->status;
                $lockedContract->markCompleted();
                $lockedContract->save();

                $this->auditService->log(
                    $actor,
                    'contract.completed',
                    'RentalContract',
                    $lockedContract->id,
                    ['status' => $oldStatus],
                    ['status' => $lockedContract->status, 'contract_code' => $lockedContract->contract_code],
                );
            }

            return $payment->fresh(['rentalContract', 'recordedBy']) ?? $payment;
        });
    }

    public function refundPayment(Payment $payment, string $reason, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $actor): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            /** @var RentalContract $lockedContract */
            $lockedContract = RentalContract::query()->lockForUpdate()->findOrFail($lockedPayment->rental_contract_id);

            if (! $actor->isActive() || ! $actor->isAdmin()) {
                throw new DomainRuleException('Only active administrators can refund recorded payments.');
            }

            $trimmedReason = trim($reason);
            if ($trimmedReason === '') {
                throw new DomainRuleException('A refund reason is required.');
            }

            $oldValues = [
                'status' => $lockedPayment->status,
                'contract_status' => $lockedContract->status,
            ];

            $lockedPayment->markRefunded();
            $lockedPayment->save();

            if ($lockedContract->status === RentalContract::STATUS_COMPLETED && $lockedContract->getRemainingBalance() > 0.009) {
                $lockedContract->status = RentalContract::STATUS_RETURNED;
                $lockedContract->save();
            }

            $this->auditService->log(
                $actor,
                'payment.refunded',
                'Payment',
                $lockedPayment->id,
                $oldValues,
                [
                    'status' => $lockedPayment->status,
                    'contract_status' => $lockedContract->status,
                    'contract_code' => $lockedContract->contract_code,
                    'amount' => (float) $lockedPayment->amount,
                    'reason' => $trimmedReason,
                ],
            );

            return $lockedPayment->fresh(['rentalContract', 'recordedBy']) ?? $lockedPayment;
        });
    }
}
