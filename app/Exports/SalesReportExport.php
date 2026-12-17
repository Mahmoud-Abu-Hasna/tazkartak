<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** One sheet per currency so money is never combined across currencies. */
class SalesReportExport implements Export, WithMultipleSheets
{
    use Exportable;

    public function __construct(public readonly ReportFilters $filters) {}

    public function sheets(): array
    {
        $currencies = ReportQuery::currencies('sales', $this->filters);

        // An empty result still yields one (heading-only) sheet; Excel needs >= 1 sheet.
        return array_map(
            fn (string $c) => new SalesCurrencySheet($this->filters, $c),
            $currencies ?: ['']
        );
    }
}
