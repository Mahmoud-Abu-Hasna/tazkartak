<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SalesCurrencySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    public function __construct(private readonly ReportFilters $filters, private readonly string $currency) {}

    public function title(): string
    {
        return $this->currency !== '' ? $this->currency : __('admin.reports.tab_sales');
    }

    public function headings(): array
    {
        return array_map(fn ($k) => __('admin.reports.col_'.$k), [
            'order', 'date', 'country', 'status', 'buyer', 'currency', 'subtotal', 'discount', 'vat', 'service_fee', 'total',
        ]);
    }

    /** Money columns G:K get an exponent-appropriate number format (cells are real numbers). */
    public function columnFormats(): array
    {
        return array_fill_keys(['G', 'H', 'I', 'J', 'K'], ReportQuery::numberFormat($this->currency));
    }

    public function array(): array
    {
        if ($this->currency === '') {
            return [];
        }

        $rows = [];
        ReportQuery::sales($this->filters)->where('currency', $this->currency)
            ->with(['buyer', 'country'])->orderBy('orders.created_at')->orderBy('orders.id')
            ->each(function ($o) use (&$rows) {
                $rows[] = [
                    ReportQuery::safeText($o->order_number),
                    $o->created_at?->toDateTimeString(),
                    ReportQuery::safeText($o->country?->name),
                    __('dashboard.status.'.$o->status),
                    ReportQuery::safeText($o->buyer?->name),
                    $o->currency,
                    ReportQuery::major($o->subtotal_minor, $o->currency),
                    ReportQuery::major($o->discount_minor, $o->currency),
                    ReportQuery::major($o->vat_minor, $o->currency),
                    ReportQuery::major($o->service_fee_minor, $o->currency),
                    ReportQuery::major($o->total_minor, $o->currency),
                ];
            });

        // Totals in this sheet's single currency only.
        $t = ReportQuery::salesTotals($this->filters)[$this->currency] ?? null;
        if ($t) {
            $c = $this->currency;
            $m = fn (string $k) => ReportQuery::major($t[$k]->minor, $c);
            $rows[] = array_fill(0, 11, '');
            $rows[] = [__('admin.reports.totals_net').' ('.$t['count'].')', '', '', '', '', $c,
                $m('subtotal_minor'), $m('discount_minor'), $m('vat_minor'), $m('service_fee_minor'), $m('total_minor')];
        }

        return $rows;
    }
}
