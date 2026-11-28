<?php

namespace App\Domain\Reports;

use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Generates fleet inventory, readiness, and utilization reports over a date range.
 *
 * Works cleanly on Member 1's fleet tables and automatically includes contract utilization
 * metrics once Member 2's rental_contracts table is merged.
 */
class FleetUtilizationReportGenerator implements ReportGeneratorInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(Carbon $startDate, Carbon $endDate, array $filters = []): array
    {
        $periodDays = max(1, (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1);

        $vehicleQuery = Vehicle::query()->with('category');

        if (! empty($filters['category_id'])) {
            $vehicleQuery->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['status'])) {
            $vehicleQuery->where('status', (string) $filters['status']);
        }

        $vehicles = $vehicleQuery->orderBy('plate_number')->get();
        $hasContractsTable = Schema::hasTable('rental_contracts');

        $contractMetricsByVehicle = [];

        if ($hasContractsTable && $vehicles->isNotEmpty()) {
            $contracts = DB::table('rental_contracts')
                ->whereIn('vehicle_id', $vehicles->pluck('id')->all())
                ->where('status', '!=', 'cancelled')
                ->whereBetween('start_date', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
                ->get(['vehicle_id', 'start_date', 'expected_return_date', 'total_amount']);

            foreach ($contracts as $contract) {
                $vehicleId = (int) $contract->vehicle_id;
                $minutes = (int) Carbon::parse($contract->start_date)->diffInMinutes(Carbon::parse($contract->expected_return_date), false);
                $days = max(1, (int) ceil($minutes / 1440));

                if (! isset($contractMetricsByVehicle[$vehicleId])) {
                    $contractMetricsByVehicle[$vehicleId] = [
                        'rental_count' => 0,
                        'rented_days' => 0,
                        'gross_billed' => 0.0,
                    ];
                }

                $contractMetricsByVehicle[$vehicleId]['rental_count']++;
                $contractMetricsByVehicle[$vehicleId]['rented_days'] += $days;
                $contractMetricsByVehicle[$vehicleId]['gross_billed'] += (float) $contract->total_amount;
            }
        }

        $rows = $vehicles->map(function (Vehicle $vehicle) use ($periodDays, $contractMetricsByVehicle): array {
            $stats = $contractMetricsByVehicle[$vehicle->id] ?? [
                'rental_count' => 0,
                'rented_days' => 0,
                'gross_billed' => 0.0,
            ];

            $utilizationPercent = min(100.0, round(($stats['rented_days'] / $periodDays) * 100, 1));

            return [
                'vehicle' => $vehicle,
                'rental_count' => $stats['rental_count'],
                'rented_days' => $stats['rented_days'],
                'utilization_percent' => $utilizationPercent,
                'gross_billed' => round($stats['gross_billed'], 2),
                'daily_potential' => round($vehicle->getDailyRate(), 2),
            ];
        });

        $totalVehicles = $vehicles->count();
        $availableCount = $vehicles->where('status', Vehicle::STATUS_AVAILABLE)->count();

        return [
            'title' => $this->getReportTitle(),
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'period_days' => $periodDays,
            'contracts_enabled' => $hasContractsTable,
            'summary' => [
                'total_vehicles' => $totalVehicles,
                'available_count' => $availableCount,
                'rented_count' => $vehicles->where('status', Vehicle::STATUS_RENTED)->count(),
                'maintenance_count' => $vehicles->where('status', Vehicle::STATUS_MAINTENANCE)->count(),
                'retired_count' => $vehicles->where('status', Vehicle::STATUS_RETIRED)->count(),
                'readiness_rate' => $totalVehicles > 0 ? round(($availableCount / $totalVehicles) * 100, 1) : 0.0,
                'average_utilization' => $rows->count() > 0 ? round((float) $rows->avg('utilization_percent'), 1) : 0.0,
                'total_billed' => round((float) $rows->sum('gross_billed'), 2),
                'daily_fleet_potential' => round((float) $rows->sum('daily_potential'), 2),
            ],
            'rows' => $rows,
        ];
    }

    public function getReportTitle(): string
    {
        return 'Fleet Utilization & Status Report';
    }

    public function getReportKey(): string
    {
        return 'fleet-utilization';
    }
}
