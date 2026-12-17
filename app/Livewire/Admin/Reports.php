<?php

namespace App\Livewire\Admin;

use App\Exports\EscrowReportExport;
use App\Exports\ListingsReportExport;
use App\Exports\SalesReportExport;
use App\Exports\UsersReportExport;
use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportQuery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Reports hub. P5.2: Sales + Escrow previews and Excel exports (one sheet per currency).
 * P5.3: Listings + Users/Sellers previews and exports (the `users` tab reuses $typeFilter as its role filter).
 *
 * The date range reuses the trait's $dateFrom / $dateTo (ISO Y-m-d, '' = open-ended).
 */
#[Layout('components.layouts.admin')]
class Reports extends Component
{
    use WithLocationFilters;

    protected string $permission = 'view-reports';

    public const TABS = ['sales', 'escrow', 'listings', 'users'];

    #[Url]
    public string $tab = 'sales';

    /** Optional status filter (order status on `sales`, transaction status on `escrow`). */
    public string $statusFilter = '';

    /** Optional transaction type filter (`escrow` tab). */
    public string $typeFilter = '';

    public const PREVIEW_LIMIT = 50;

    protected function filterProps(): array
    {
        return ['search', 'country_id', 'city_id', 'venue_id', 'dateFrom', 'dateTo', 'statusFilter', 'typeFilter'];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true)) {
            $this->tab = $tab;
            $this->statusFilter = '';
            $this->typeFilter = '';
        }
    }

    public function updatedTab(): void
    {
        // A tampered/stale ?tab= falls back to the default.
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'sales';
        }
    }

    public function updatedDateFrom(): void
    {
        $this->dateFrom = $this->normalizeDate($this->dateFrom);
    }

    public function updatedDateTo(): void
    {
        $this->dateTo = $this->normalizeDate($this->dateTo);
    }

    public function canExport(): bool
    {
        return (bool) Auth::user()?->can('export-reports');
    }

    public function export()
    {
        $this->authorizeManage('export-reports');

        $name = fn (string $key) => __('admin.reports.file_'.$key).'-'.now()->toDateString().'.xlsx';

        return match ($this->tab) {
            'sales' => Excel::download(new SalesReportExport($this->reportFilters()), $name('sales')),
            'escrow' => Excel::download(new EscrowReportExport($this->reportFilters()), $name('escrow')),
            'listings' => Excel::download(new ListingsReportExport($this->reportFilters()), $name('listings')),
            'users' => Excel::download(new UsersReportExport($this->reportFilters()), $name('users')),
        };
    }

    /** The exact filter set behind the on-screen data (the export reuses it). */
    protected function reportFilters(): ReportFilters
    {
        return new ReportFilters(
            search: $this->search,
            countryId: $this->country_id,
            cityId: $this->city_id,
            venueId: $this->venue_id,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            status: $this->statusFilter,
            type: $this->typeFilter,
        );
    }

    public function mount(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'sales';
        }
        $this->dateFrom = $this->normalizeDate($this->dateFrom);
        $this->dateTo = $this->normalizeDate($this->dateTo);
    }

    /** Lenient: valid date -> Y-m-d, anything else -> '' (open-ended). */
    private function normalizeDate(string $value): string
    {
        if (trim($value) === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return '';
        }
    }

    public function render()
    {
        $f = $this->reportFilters();
        $data = [];

        if ($this->tab === 'sales') {
            $rows = ReportQuery::sales($f)->with(['buyer', 'country'])->latest('orders.created_at')->latest('orders.id');
            $data['rowCount'] = (clone $rows)->reorder()->count();
            $data['rows'] = $rows->limit(self::PREVIEW_LIMIT)->get();
            $data['salesTotals'] = ReportQuery::salesTotals($f);
        } elseif ($this->tab === 'escrow') {
            $rows = ReportQuery::escrow($f)->with(['order', 'user'])->latest('transactions.created_at')->latest('transactions.id');
            $data['rowCount'] = (clone $rows)->reorder()->count();
            $data['rows'] = $rows->limit(self::PREVIEW_LIMIT)->get();
            $data['escrowTotals'] = ReportQuery::escrowTotals($f);
        } elseif ($this->tab === 'listings') {
            $rows = ReportQuery::listings($f)->with(['event', 'sector', 'seller', 'reviewer'])->latest('listings.created_at')->latest('listings.id');
            $data['rowCount'] = (clone $rows)->reorder()->count();
            $data['rows'] = $rows->limit(self::PREVIEW_LIMIT)->get();
            $data['listingsTotals'] = ReportQuery::listingsTotals($f);
        } else {
            $rows = ReportQuery::withListingCounts(ReportQuery::users($f))->with('roles')->latest('users.created_at')->latest('users.id');
            $data['rowCount'] = (clone $rows)->reorder()->count();
            $data['rows'] = $rows->limit(self::PREVIEW_LIMIT)->get();
            $data['volumes'] = ReportQuery::sellerVolumes($data['rows']->pluck('id')->all());
            $data['usersTotals'] = ReportQuery::usersTotals($f);
        }

        return view('livewire.admin.reports', [
            'tab' => $this->tab,
            'tabs' => self::TABS,
            'canExport' => $this->canExport(),
            'previewLimit' => self::PREVIEW_LIMIT,
            'orderStatuses' => ReportQuery::ORDER_STATUSES,
            'txStatuses' => ReportQuery::TX_STATUSES,
            'txTypes' => ReportQuery::TX_TYPES,
            'listingStatuses' => ReportQuery::LISTING_STATUSES,
            'userRoles' => ReportQuery::USER_ROLES,
            'preview' => collect(self::TABS)->mapWithKeys(fn ($t) => [$t => collect()])
                ->put($this->tab, $data['rows'] ?? collect())->all(),
        ] + $data + $this->locationOptions())->title(__('admin.reports.title'));
    }
}
