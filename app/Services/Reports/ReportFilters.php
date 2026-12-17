<?php

namespace App\Services\Reports;

/**
 * Plain filter bag shared by the on-screen report preview and the Excel exports,
 * so the export always equals what the admin sees.
 */
final class ReportFilters
{
    public function __construct(
        public readonly string $search = '',
        public readonly ?int $countryId = null,
        public readonly ?int $cityId = null,
        public readonly ?int $venueId = null,
        public readonly string $dateFrom = '',
        public readonly string $dateTo = '',
        public readonly string $status = '',
        public readonly string $type = '',
    ) {}
}
