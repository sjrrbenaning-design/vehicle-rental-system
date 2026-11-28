<?php

namespace App\Domain\Reports;

use Carbon\Carbon;

/**
 * Common contract for operational report generators supporting date filters and printable views.
 */
interface ReportGeneratorInterface
{
    /**
     * Generate structured report metrics and tabular rows for the requested date range.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(Carbon $startDate, Carbon $endDate, array $filters = []): array;

    public function getReportTitle(): string;

    public function getReportKey(): string;
}
