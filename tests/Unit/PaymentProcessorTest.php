<?php

use App\Domain\Exceptions\DomainRuleException;
use App\Domain\Payments\BankTransferPaymentProcessor;
use App\Domain\Payments\CardPaymentProcessor;
use App\Domain\Payments\CashPaymentProcessor;
use App\Domain\Payments\PaymentProcessorInterface;
use App\Domain\Payments\PaymentResult;
use App\Models\Payment;
use App\Models\RentalContract;
use Tests\TestCase;

uses(TestCase::class);

it('encapsulates payment outcome invariants inside PaymentResult', function (): void {
    $result = new PaymentResult(true, 'REF-1001', 250.50, 'Accepted');

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getReferenceNumber())->toBe('REF-1001')
        ->and($result->getChangeDue())->toBe(250.50)
        ->and($result->getMessage())->toBe('Accepted');

    expect(fn () => new PaymentResult(true, '   '))
        ->toThrow(DomainRuleException::class, 'reference number is required');

    expect(fn () => new PaymentResult(true, 'REF-1002', -10.0))
        ->toThrow(DomainRuleException::class, 'cannot be negative');
});

it('processes cash, bank transfer, and card payments polymorphically through PaymentProcessorInterface', function (): void {
    $contract = new RentalContract(['contract_code' => 'RNT-20261129-POLY']);

    /** @var list<array{processor: PaymentProcessorInterface, code: string, metadata: array<string, mixed>, expectedChange: float}> $cases */
    $cases = [
        [
            'processor' => new CashPaymentProcessor,
            'code' => Payment::METHOD_CASH,
            'metadata' => ['cash_tendered' => 3000.00],
            'expectedChange' => 500.00,
        ],
        [
            'processor' => new BankTransferPaymentProcessor,
            'code' => Payment::METHOD_BANK_TRANSFER,
            'metadata' => ['bank_name' => 'BPI', 'transfer_reference' => 'bpi-ref-99102'],
            'expectedChange' => 0.00,
        ],
        [
            'processor' => new CardPaymentProcessor,
            'code' => Payment::METHOD_CARD,
            'metadata' => ['card_last_four' => '4242', 'approval_code' => 'appr991'],
            'expectedChange' => 0.00,
        ],
    ];

    foreach ($cases as $case) {
        $processor = $case['processor'];
        expect($processor)->toBeInstanceOf(PaymentProcessorInterface::class)
            ->and($processor->getMethodCode())->toBe($case['code']);

        $result = $processor->process($contract, 2500.00, $case['metadata']);

        expect($result->isSuccess())->toBeTrue()
            ->and($result->getChangeDue())->toBe($case['expectedChange'])
            ->and($result->getReferenceNumber())->not->toBeEmpty();
    }
});

it('rejects invalid method-specific metadata in concrete payment processors', function (): void {
    $contract = new RentalContract(['contract_code' => 'RNT-20261129-ERR']);

    $cash = new CashPaymentProcessor;
    expect(fn () => $cash->process($contract, 2000.00, ['cash_tendered' => 1500.00]))
        ->toThrow(DomainRuleException::class, 'less than the payment amount');

    $bank = new BankTransferPaymentProcessor;
    expect(fn () => $bank->process($contract, 2000.00, ['bank_name' => '', 'transfer_reference' => '12345']))
        ->toThrow(DomainRuleException::class, 'Bank name is required');
    expect(fn () => $bank->process($contract, 2000.00, ['bank_name' => 'BDO', 'transfer_reference' => '123']))
        ->toThrow(DomainRuleException::class, 'at least 5 characters');

    $card = new CardPaymentProcessor;
    expect(fn () => $card->process($contract, 2000.00, ['card_last_four' => '12A4', 'approval_code' => 'APP123']))
        ->toThrow(DomainRuleException::class, 'exactly 4 numeric digits');
    expect(fn () => $card->process($contract, 2000.00, ['card_last_four' => '1234', 'approval_code' => 'AB']))
        ->toThrow(DomainRuleException::class, 'at least 4 characters');
});
