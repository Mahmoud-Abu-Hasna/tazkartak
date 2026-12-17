<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * One sheet per SALES-VOLUME currency (a seller active in two currencies appears on both sheets, with
 * that currency's volume only). Users with no sales at all go on a dedicated "no sales" sheet
 * (currency '' / volume 0) so no currency is ever assumed for them.
 */
class UsersReportExport implements Export, WithMultipleSheets
{
    use Exportable;

    public function __construct(public readonly ReportFilters $filters) {}

    public function sheets(): array
    {
        $sheets = array_map(
            fn (string $c) => new UsersCurrencySheet($this->filters, $c),
            ReportQuery::currencies('users', $this->filters)
        );

        $withVolume = array_keys(ReportQuery::sellerVolumes(ReportQuery::users($this->filters)->reorder()->select('users.id')));
        $noSales = ReportQuery::users($this->filters)->reorder()->whereNotIn('users.id', $withVolume ?: [0])->exists();
        if ($noSales || $sheets === []) {
            $sheets[] = new UsersCurrencySheet($this->filters, '');
        }

        return $sheets;
    }
}
