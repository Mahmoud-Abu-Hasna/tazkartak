<?php

namespace App\Exports;

use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class EscrowCurrencySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    public function __construct(private readonly ReportFilters $filters, private readonly string $currency) {}

    public function title(): string
    {
        return $this->currency !== '' ? $this->currency : __('admin.reports.tab_escrow');
    }

    public function headings(): array
    {
        return array_map(fn ($k) => __('admin.reports.col_'.$k), [
            'date', 'type', 'status', 'order', 'user', 'currency', 'amount',
        ]);
    }

    /** Amount column G gets an exponent-appropriate number format (cells are real numbers). */
    public function columnFormats(): array
    {
        return ['G' => ReportQuery::numberFormat($this->currency)];
    }

    public function array(): array
    {
        if ($this->currency === '') {
            return [];
        }

        $rows = [];
        ReportQuery::escrow($this->filters)->where('currency', $this->currency)
            ->with(['order', 'user'])->orderBy('transactions.created_at')->orderBy('transactions.id')
            ->each(function ($t) use (&$rows) {
                $rows[] = [
                    $t->created_at?->toDateTimeString(),
                    ReportQuery::typeLabel($t),
                    __('admin.reports.tx_status_'.$t->status),
                    ReportQuery::safeText($t->order?->order_number),
                    ReportQuery::safeText($t->user?->name),
                    $t->currency,
                    ReportQuery::major($t->amount_minor, $t->currency),
                ];
            });

        // Per-type totals in this sheet's single currency only.
        $totals = ReportQuery::escrowTotals($this->filters)[$this->currency] ?? [];
        if ($totals) {
            $rows[] = array_fill(0, 7, '');
            foreach ($totals as $type => $t) {
                $rows[] = [__('admin.reports.totals'), __('admin.reports.type_'.$type).' ('.$t['count'].')', '', '', '', $this->currency, ReportQuery::major($t['amount']->minor, $this->currency)];
            }
        }

        return $rows;
    }
}
