<?php

namespace App\Http\Controllers;

use App\Domain\Reports\RevenueReportGenerator;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly RevenueReportGenerator $revenueReportGenerator,
    ) {}

    public function revenue(Request $request): View
    {
        Gate::authorize('view-reports');

        $startDate = $this->parseDateOrDefault($request->query('start_date'), now()->startOfMonth());
        $endDate = $this->parseDateOrDefault($request->query('end_date'), now());

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $paymentMethod = (string) $request->query('payment_method', '');
        $status = (string) $request->query('status', '');

        $report = $this->revenueReportGenerator->generate($startDate, $endDate, [
            'payment_method' => $paymentMethod,
            'status' => $status,
        ]);

        $methods = Payment::methods();
        $statuses = Payment::statuses();

        return view('reports.revenue', compact('report', 'methods', 'statuses', 'paymentMethod', 'status'));
    }

    private function parseDateOrDefault(mixed $value, Carbon $fallback): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value);
        } catch (InvalidFormatException) {
            return $fallback;
        }
    }
}
