<?php

namespace App\Http\Controllers;

use App\Domain\Reports\RevenueReportGenerator;
use App\Models\Payment;
use Carbon\Carbon;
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

        $startDate = $request->filled('start_date')
            ? Carbon::parse((string) $request->query('start_date'))
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse((string) $request->query('end_date'))
            : now();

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
}
