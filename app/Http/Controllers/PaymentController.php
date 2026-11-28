<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainRuleException;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function store(StorePaymentRequest $request, RentalContract $rental): RedirectResponse
    {
        Gate::authorize('recordPayment', $rental);

        $data = $request->validated();

        try {
            $payment = $this->paymentService->recordPayment(
                $rental,
                (string) $data['payment_method'],
                (float) $data['amount'],
                $data,
                $request->user(),
            );
        } catch (DomainRuleException $e) {
            return redirect()->route('rentals.show', $rental)->withInput()->with('error', $e->getMessage());
        }

        $result = $this->paymentService->getLastResult();
        $changeSuffix = ($result !== null && $result->getChangeDue() > 0)
            ? sprintf(' Change due: PHP %.2f.', $result->getChangeDue())
            : '';

        return redirect()->route('rentals.show', $rental)
            ->with(
                'success',
                sprintf(
                    'Payment of PHP %.2f recorded (Ref: %s).%s',
                    (float) $payment->amount,
                    (string) $payment->reference_number,
                    $changeSuffix,
                )
            );
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('refund', $payment);

        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $refunded = $this->paymentService->refundPayment(
                $payment,
                (string) $validated['refund_reason'],
                $request->user(),
            );
        } catch (DomainRuleException $e) {
            return redirect()->route('rentals.show', $payment->rental_contract_id)->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $refunded->rental_contract_id)
            ->with('success', sprintf('Payment %s (PHP %.2f) has been refunded.', (string) $refunded->reference_number, (float) $refunded->amount));
    }
}
