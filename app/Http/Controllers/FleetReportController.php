<?php

namespace App\Http\Controllers;

use App\Domain\Reports\FleetUtilizationReportGenerator;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FleetReportController extends Controller
{
    public function __construct(
        private readonly FleetUtilizationReportGenerator $reportGenerator,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-reports');

        $startDate = $this->parseDateOrDefault($request->query('start_date'), now()->startOfMonth());
        $endDate = $this->parseDateOrDefault($request->query('end_date'), now());

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $categoryId = (string) $request->query('category_id', '');
        $status = (string) $request->query('status', '');

        $report = $this->reportGenerator->generate($startDate, $endDate, [
            'category_id' => $categoryId,
            'status' => $status,
        ]);

        $categories = VehicleCategory::query()->orderBy('name')->get();
        $statuses = Vehicle::statuses();

        return view('reports.fleet-utilization', compact('report', 'categories', 'statuses', 'categoryId', 'status'));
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
