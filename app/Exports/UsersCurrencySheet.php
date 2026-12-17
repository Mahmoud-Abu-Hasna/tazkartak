<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class UsersCurrencySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    /** $currency '' = the "no sales" sheet (users without any sales volume). */
    public function __construct(private readonly ReportFilters $filters, private readonly string $currency) {}

    public function title(): string
    {
        return $this->currency !== '' ? $this->currency : __('admin.reports.sheet_no_sales');
    }

    public function headings(): array
    {
        return array_map(fn ($k) => __('admin.reports.col_'.$k), [
            'name', 'email', 'roles', 'registered', 'listings', 'sold', 'currency', 'volume',
        ]);
    }

    public function columnFormats(): array
    {
        return ['H' => ReportQuery::numberFormat($this->currency)];
    }

    public function array(): array
    {
        $volumes = ReportQuery::sellerVolumes(ReportQuery::users($this->filters)->reorder()->select('users.id'));

        $rows = [];
        $sum = 0;
        $count = 0;
        ReportQuery::withListingCounts(ReportQuery::users($this->filters))->with('roles')
            ->orderBy('users.created_at')->orderBy('users.id')
            ->each(function ($u) use (&$rows, &$sum, &$count, $volumes) {
                $mine = $volumes[$u->id] ?? [];
                if ($this->currency === '' ? $mine !== [] : ! isset($mine[$this->currency])) {
                    return;
                }
                $minor = $this->currency === '' ? 0 : $mine[$this->currency];
                $sum += $minor;
                $count++;
                $rows[] = [
                    ReportQuery::safeText($u->name),
                    ReportQuery::safeText($u->email),
                    ReportQuery::safeText(ReportQuery::rolesLabel($u)),
                    $u->created_at?->toDateTimeString(),
                    (int) $u->listings_count,
                    (int) $u->sold_listings_count,
                    $this->currency,
                    ReportQuery::major($minor, $this->currency ?: 'SAR'),
                ];
            });

        if ($this->currency !== '' && $count > 0) {
            $rows[] = array_fill(0, 8, '');
            $rows[] = [__('admin.reports.totals').' ('.$count.')', '', '', '', '', '', $this->currency,
                ReportQuery::major($sum, $this->currency)];
        }

        return $rows;
    }
}
