<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ListingsCurrencySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    public function __construct(private readonly ReportFilters $filters, private readonly string $currency) {}

    public function title(): string
    {
        return $this->currency !== '' ? $this->currency : __('admin.reports.tab_listings');
    }

    public function headings(): array
    {
        return array_map(fn ($k) => __('admin.reports.col_'.$k), [
            'listing', 'event', 'sector', 'seller', 'status', 'currency', 'quantity', 'price', 'value',
            'review', 'reviewer', 'reviewed_at',
        ]);
    }

    /** Money columns H (unit price) and I (price x quantity) are real numbers with a currency-exponent format. */
    public function columnFormats(): array
    {
        return array_fill_keys(['H', 'I'], ReportQuery::numberFormat($this->currency));
    }

    public function array(): array
    {
        if ($this->currency === '') {
            return [];
        }

        $rows = [];
        ReportQuery::listings($this->filters)->where('listings.currency', $this->currency)
            ->with(['event', 'sector', 'seller', 'reviewer'])->orderBy('listings.created_at')->orderBy('listings.id')
            ->each(function ($l) use (&$rows) {
                $rows[] = [
                    $l->id,
                    ReportQuery::safeText($l->event?->title),
                    ReportQuery::safeText($l->sector?->code), // single source: event_sectors.code
                    ReportQuery::safeText($l->seller?->name),
                    __('dashboard.status.'.$l->status),
                    $l->currency,
                    $l->quantity,
                    ReportQuery::major($l->price_minor, $l->currency),
                    ReportQuery::major($l->price_minor * $l->quantity, $l->currency),
                    ReportQuery::reviewLabel($l),
                    ReportQuery::safeText($l->reviewer?->name),
                    $l->reviewed_at?->toDateTimeString(),
                ];
            });

        // Totals in this sheet's single currency only.
        $t = ReportQuery::listingsTotals($this->filters)[$this->currency] ?? null;
        if ($t) {
            $rows[] = array_fill(0, 12, '');
            $rows[] = [__('admin.reports.totals').' ('.$t['count'].')', '', '', '', '', $this->currency, '', '',
                ReportQuery::major($t['value']->minor, $this->currency), '', '', ''];
        }

        return $rows;
    }
}
