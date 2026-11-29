<?php

namespace App\Domain\Reports;

use App\Models\Payment;
use App\Models\ReturnInspection;
use Carbon\Carbon;

/**
 * Generates revenue, payment method breakdown, refund, and penalty reports
 * over a selected date range.
 */
class RevenueReportGenerator implements ReportGeneratorInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(Carbon $startDate, Carbon $endDate, array $filters = []): array
    {
        $from = $startDate->copy()->startOfDay();
        $to = $endDate->copy()->endOfDay();

        $payments = Payment::query()
            ->with(['rentalContract.customer', 'rentalContract.vehicle', 'recordedBy'])
            ->whereBetween('paid_at', [$from, $to])
            ->when(! empty($filters['payment_method']), fn ($query) => $query->where('payment_method', (string) $filters['payment_method']))
            ->when(! empty($filters['status']), fn ($query) => $query->where('status', (string) $filters['status']))
            ->orderByDesc('paid_at')
            ->get();

        $paidPayments = $payments->where('status', Payment::STATUS_PAID);
        $refundedPayments = $payments->where('status', Payment::STATUS_REFUNDED);

        $netRevenue = round((float) $paidPayments->sum('amount'), 2);
        $totalRefunded = round((float) $refundedPayments->sum('amount'), 2);
        $totalCollected = round($netRevenue + $totalRefunded, 2);

        $byMethod = [];
        foreach (Payment::methods() as $method) {
            $methodPaid = $paidPayments->where('payment_method', $method);
            $byMethod[$method] = [
                'count' => $methodPaid->count(),
                'amount' => round((float) $methodPaid->sum('amount'), 2),
            ];
        }

        $inspections = ReturnInspection::query()
            ->whereBetween('inspected_at', [$from, $to])
            ->get(['late_fee', 'damage_fee']);

        $totalLateFees = round((float) $inspections->sum('late_fee'), 2);
        $totalDamageFees = round((float) $inspections->sum('damage_fee'), 2);

        return [
            'title' => $this->getReportTitle(),
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'summary' => [
                'total_collected' => $totalCollected,
                'total_refunded' => $totalRefunded,
                'net_revenue' => $netRevenue,
                'transaction_count' => $payments->count(),
                'paid_count' => $paidPayments->count(),
                'refund_count' => $refundedPayments->count(),
                'total_late_fees' => $totalLateFees,
                'total_damage_fees' => $totalDamageFees,
                'total_penalties' => round($totalLateFees + $totalDamageFees, 2),
            ],
            'by_method' => $byMethod,
            'rows' => $payments,
        ];
    }

    public function getReportTitle(): string
    {
        return 'Revenue & Payments Report';
    }

    public function getReportKey(): string
    {
        return 'revenue';
    }
}
