<?php

namespace Tests\Feature;

use App\Exports\EscrowReportExport;
use App\Exports\SalesReportExport;
use App\Livewire\Admin\Reports;
use App\Models\Country;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** P5.2: Sales + Escrow reports — preview, per-currency totals, filters, xlsx export. */
class AdminReportsSalesEscrowTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        DB::table('transactions')->delete();
        DB::table('payments')->delete();
        DB::table('order_items')->delete();
        DB::table('orders')->delete();
        $this->app->setLocale('en');
    }

    protected function adminWith(array $permissions): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->givePermissionTo($permissions);

        return $u;
    }

    protected function viewer(): User
    {
        return $this->adminWith(['view-reports']);
    }

    protected function exporter(): User
    {
        return $this->adminWith(['view-reports', 'export-reports']);
    }

    protected function country(string $code): Country
    {
        return Country::where('code', $code)->firstOrFail();
    }

    /** An order in the given country's currency, attached to an event in that country. */
    protected function order(string $cc, array $amounts = [], string $status = Order::STATUS_PAID, ?string $createdAt = null): Order
    {
        $country = $this->country($cc);
        $this->seq++;

        $event = Event::where('country_id', $country->id)->first();
        if (! $event) {
            $event = Event::first()->replicate();
            $event->country_id = $country->id;
            $event->slug = 'rep-evt-'.$cc.'-'.$this->seq;
            $event->save();
        }
        $listing = Listing::where('event_id', $event->id)->first();
        if (! $listing) {
            $listing = Listing::first()->replicate();
            $listing->event_id = $event->id;
            $listing->currency = $country->currency_code;
            $listing->save();
        }

        $o = Order::create($amounts + [
            'order_number' => 'RPT-'.$cc.'-'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT),
            'buyer_id' => User::factory()->create(['is_buyer' => true, 'name' => 'Buyer '.$this->seq])->id,
            'country_id' => $country->id,
            'currency' => $country->currency_code,
            'subtotal_minor' => 10000, 'discount_minor' => 1000, 'vat_minor' => 1350,
            'service_fee_minor' => 900, 'total_minor' => 11250,
            'status' => $status,
        ]);
        OrderItem::create([
            'order_id' => $o->id, 'listing_id' => $listing->id, 'seller_id' => $listing->seller_id, 'quantity' => 1,
            'unit_price_minor' => $o->subtotal_minor, 'line_total_minor' => $o->subtotal_minor, 'currency' => $o->currency,
        ]);
        if ($createdAt) {
            $o->forceFill(['created_at' => $createdAt])->save();
        }

        return $o;
    }

    protected function tx(Order $o, string $type, int $minor, string $status = Transaction::STATUS_PENDING, array $meta = []): Transaction
    {
        return Transaction::create([
            'order_id' => $o->id, 'user_id' => $o->buyer_id, 'type' => $type, 'amount_minor' => $minor,
            'currency' => $o->currency, 'status' => $status, 'meta' => $meta ?: null,
        ]);
    }

    public function test_sales_totals_are_per_currency_and_never_cross(): void
    {
        $this->order('SA', ['subtotal_minor' => 10000, 'total_minor' => 11250]);
        $this->order('SA', ['subtotal_minor' => 20000, 'total_minor' => 22500]);
        $this->order('AE', ['subtotal_minor' => 99900, 'total_minor' => 105000]);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->assertSet('tab', 'sales');
        $totals = $c->viewData('salesTotals');

        $this->assertSame(['AED', 'SAR'], array_keys($totals));
        $this->assertSame(2, $totals['SAR']['count']);
        $this->assertSame(30000, $totals['SAR']['subtotal_minor']->minor);
        $this->assertSame(33750, $totals['SAR']['total_minor']->minor);
        $this->assertSame('SAR', $totals['SAR']['total_minor']->currency);
        $this->assertSame(1, $totals['AED']['count']);
        $this->assertSame(99900, $totals['AED']['subtotal_minor']->minor);
        $this->assertSame(105000, $totals['AED']['total_minor']->minor);
        $c->assertSee('data-currency="SAR"', false)->assertSee('data-currency="AED"', false);
    }

    public function test_refunded_orders_are_rows_but_excluded_from_net_totals(): void
    {
        $this->order('SA', ['subtotal_minor' => 10000, 'total_minor' => 11250]);
        $this->order('AE', ['subtotal_minor' => 50000, 'total_minor' => 55000]);
        $refunded = $this->order('SA', ['subtotal_minor' => 4000, 'total_minor' => 4500], Order::STATUS_REFUNDED);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class);

        $this->assertTrue($c->viewData('rows')->contains('id', $refunded->id));
        $c->assertSee($refunded->order_number)->assertSee('Net sales (excl. refunded)');

        $t = $c->viewData('salesTotals');
        $this->assertSame(1, $t['SAR']['count']);
        $this->assertSame(10000, $t['SAR']['subtotal_minor']->minor);
        $this->assertSame(11250, $t['SAR']['total_minor']->minor);
        $this->assertSame(55000, $t['AED']['total_minor']->minor);
    }

    public function test_export_keeps_refunded_rows_but_nets_totals(): void
    {
        $this->order('SA', ['subtotal_minor' => 10000, 'discount_minor' => 0, 'vat_minor' => 0, 'service_fee_minor' => 0, 'total_minor' => 10000]);
        $this->order('SA', ['subtotal_minor' => 4000, 'discount_minor' => 0, 'vat_minor' => 0, 'service_fee_minor' => 0, 'total_minor' => 4000], Order::STATUS_REFUNDED);

        $rows = (new SalesReportExport(new \App\Services\Reports\ReportFilters))->sheets()[0]->array();
        $this->assertCount(4, $rows); // 2 orders + blank + totals
        $this->assertEquals(100.0, end($rows)[10]); // refunded 40.00 not in the total
    }

    public function test_sales_row_matches_order_accessors(): void
    {
        $o = $this->order('SA', [
            'subtotal_minor' => 12345, 'discount_minor' => 345, 'vat_minor' => 1800,
            'service_fee_minor' => 777, 'total_minor' => 14577,
        ]);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class);
        $row = $c->viewData('rows')->first();

        $this->assertSame($o->id, $row->id);
        foreach (['subtotal', 'discount', 'vat', 'total'] as $m) {
            $this->assertSame($o->fresh()->{$m}()->format(), $row->{$m}()->format());
            $c->assertSee($o->fresh()->{$m}()->format());
        }
        $c->assertSee(Money::of(777, 'SAR')->format())->assertSee($o->order_number);

        $t = $c->viewData('salesTotals')['SAR'];
        $this->assertSame([12345, 345, 1800, 777, 14577], array_map(fn ($k) => $t[$k]->minor,
            ['subtotal_minor', 'discount_minor', 'vat_minor', 'service_fee_minor', 'total_minor']));
    }

    public function test_sales_filters_narrow_by_date_country_status(): void
    {
        $old = $this->order('SA', [], Order::STATUS_PAID, '2026-01-10 12:00:00');
        $new = $this->order('SA', [], Order::STATUS_RELEASED, '2026-03-10 12:00:00');
        $ae = $this->order('AE', [], Order::STATUS_PAID, '2026-03-11 12:00:00');
        $pending = $this->order('SA', [], Order::STATUS_PENDING, '2026-03-12 12:00:00');

        $ids = fn ($c) => $c->viewData('rows')->pluck('id')->sort()->values()->all();
        $c = Livewire::actingAs($this->viewer())->test(Reports::class);

        // Default excludes unpaid/cancelled orders.
        $this->assertSame(collect([$old, $new, $ae])->pluck('id')->sort()->values()->all(), $ids($c));

        $this->assertSame([$new->id, $ae->id], $ids($c->set('dateFrom', '2026-03-01')));
        $this->assertSame([$new->id], $ids($c->set('dateTo', '2026-03-10')));
        $c->set('dateFrom', '')->set('dateTo', '');

        $this->assertSame([$old->id, $new->id], $ids($c->set('country_id', $this->country('SA')->id)));
        $this->assertSame([$new->id], $ids($c->set('statusFilter', Order::STATUS_RELEASED)));
        $this->assertSame([$pending->id], $ids($c->set('statusFilter', Order::STATUS_PENDING)));
        $this->assertSame([$ae->id], $ids($c->set('country_id', $this->country('AE')->id)->set('statusFilter', '')));
    }

    public function test_escrow_totals_group_by_currency_and_type_with_labelled_penalty(): void
    {
        $sa = $this->order('SA');
        $ae = $this->order('AE');
        $this->tx($sa, Transaction::TYPE_ESCROW_HOLD, 10000);
        $this->tx($sa, Transaction::TYPE_ESCROW_HOLD, 5000);
        $this->tx($sa, Transaction::TYPE_ESCROW_HOLD, 7777, Transaction::STATUS_VOID); // excluded from totals
        $this->tx($sa, Transaction::TYPE_FEE, 900);
        $this->tx($sa, Transaction::TYPE_PENALTY, 12000, Transaction::STATUS_PENDING, ['reason' => 'double_use']);
        $this->tx($ae, Transaction::TYPE_PAYOUT, 4000, Transaction::STATUS_RELEASED);
        $this->tx($ae, Transaction::TYPE_REFUND, 300);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'escrow');
        $totals = $c->viewData('escrowTotals');

        $this->assertSame(15000, $totals['SAR']['escrow_hold']['amount']->minor);
        $this->assertSame(2, $totals['SAR']['escrow_hold']['count']);
        $this->assertSame(900, $totals['SAR']['fee']['amount']->minor);
        $this->assertSame(12000, $totals['SAR']['penalty']['amount']->minor);
        $this->assertArrayNotHasKey('payout', $totals['SAR']);
        $this->assertSame(4000, $totals['AED']['payout']['amount']->minor);
        $this->assertSame(300, $totals['AED']['refund']['amount']->minor);
        $this->assertArrayNotHasKey('escrow_hold', $totals['AED']);

        // 120% penalty row is detectable + labelled.
        $c->assertSee('data-double-use="1"', false)->assertSee('Double-use penalty (120%)');
        $this->assertTrue($c->viewData('rows')->contains(fn ($t) => \App\Services\Reports\ReportQuery::isDoubleUse($t)));

        // Type filter narrows.
        $c->set('typeFilter', Transaction::TYPE_PAYOUT);
        $this->assertSame([Transaction::TYPE_PAYOUT], $c->viewData('rows')->pluck('type')->unique()->values()->all());
    }

    public function test_sales_export_downloads_xlsx_one_sheet_per_currency(): void
    {
        Excel::fake();
        $this->order('SA');
        $this->order('AE');

        Livewire::actingAs($this->exporter())->test(Reports::class)->set('tab', 'sales')->call('export');

        Excel::assertDownloaded('sales-report-'.now()->toDateString().'.xlsx', function (SalesReportExport $e) {
            $sheets = $e->sheets();
            $titles = array_map(fn ($s) => $s->title(), $sheets);
            $this->assertSame(['AED', 'SAR'], $titles);
            $sar = $sheets[1]->array();
            $this->assertCount(3, $sar); // 1 order + blank + totals
            $this->assertSame('Currency', $sheets[1]->headings()[5]);
            // Money cells are real NUMBERS in major units (112.50), not formatted strings.
            $this->assertSame('SAR', $sar[0][5]);
            foreach ([6, 7, 8, 9, 10] as $col) {
                $this->assertIsNumeric($sar[0][$col]);
                $this->assertFalse(is_string($sar[0][$col]));
            }
            $this->assertEquals([100.0, 10.0, 13.5, 9.0, 112.5], array_slice($sar[0], 6, 5));
            // Totals row is numeric too and carries the currency.
            $this->assertSame('SAR', $sar[2][5]);
            $this->assertEquals([100.0, 10.0, 13.5, 9.0, 112.5], array_slice($sar[2], 6, 5));
            $this->assertStringContainsString('Net sales', $sar[2][0]);
            $this->assertSame('#,##0.00', $sheets[1]->columnFormats()['K']);
            $this->assertSame('AED', $sheets[0]->array()[0][5]);

            return true;
        });
    }

    public function test_sales_export_single_currency_is_one_sheet_and_respects_filters(): void
    {
        Excel::fake();
        $this->order('SA');
        $this->order('AE');

        Livewire::actingAs($this->exporter())->test(Reports::class)
            ->set('country_id', $this->country('SA')->id)->call('export');

        Excel::assertDownloaded('sales-report-'.now()->toDateString().'.xlsx',
            fn (SalesReportExport $e) => count($e->sheets()) === 1 && $e->sheets()[0]->title() === 'SAR');
    }

    public function test_escrow_export_downloads_with_penalty_label(): void
    {
        Excel::fake();
        $sa = $this->order('SA');
        $this->tx($sa, Transaction::TYPE_PENALTY, 12000, Transaction::STATUS_PENDING, ['reason' => 'double_use']);

        Livewire::actingAs($this->exporter())->test(Reports::class)->call('setTab', 'escrow')->call('export');

        Excel::assertDownloaded('escrow-report-'.now()->toDateString().'.xlsx', function (EscrowReportExport $e) {
            $this->assertCount(1, $e->sheets());
            $this->assertStringContainsString('Double-use penalty (120%)', json_encode($e->sheets()[0]->array()));
            $row = $e->sheets()[0]->array()[0];
            $this->assertSame('SAR', $row[5]);
            $this->assertEquals(120.0, $row[6]);
            $this->assertFalse(is_string($row[6]));
            $this->assertSame('Currency', $e->sheets()[0]->headings()[5]);

            return true;
        });
    }

    public function test_escrow_rows_exclude_void_by_default_and_reconcile_with_totals(): void
    {
        $sa = $this->order('SA');
        $this->tx($sa, Transaction::TYPE_ESCROW_HOLD, 10000);
        $void = $this->tx($sa, Transaction::TYPE_ESCROW_HOLD, 7777, Transaction::STATUS_VOID);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'escrow');
        $rows = $c->viewData('rows');
        $this->assertFalse($rows->contains('id', $void->id));
        $this->assertSame(
            (int) $rows->sum('amount_minor'),
            $c->viewData('escrowTotals')['SAR']['escrow_hold']['amount']->minor,
        );

        // Export rows agree too (1 row + blank + totals row).
        $sheet = (new EscrowReportExport(new \App\Services\Reports\ReportFilters))->sheets()[0]->array();
        $this->assertCount(3, $sheet);

        // Explicitly filtering to void still surfaces it.
        $c->set('statusFilter', Transaction::STATUS_VOID);
        $this->assertSame([$void->id], $c->viewData('rows')->pluck('id')->all());
    }

    public function test_export_neutralizes_formula_injection_in_text_cells_but_keeps_numbers(): void
    {
        $evil = '=HYPERLINK("http://evil","x")';
        $o = $this->order('SA');
        $o->buyer->forceFill(['name' => $evil])->save();
        $this->tx($o, Transaction::TYPE_ESCROW_HOLD, 10000);

        $sales = (new SalesReportExport(new \App\Services\Reports\ReportFilters))->sheets()[0]->array();
        $this->assertSame("'".$evil, $sales[0][4]);
        $this->assertEquals(100.0, $sales[0][6]);
        $this->assertFalse(is_string($sales[0][6]));

        $escrow = (new EscrowReportExport(new \App\Services\Reports\ReportFilters))->sheets()[0]->array();
        $this->assertSame("'".$evil, $escrow[0][4]);
        $this->assertFalse(is_string($escrow[0][6]));

        $this->assertNull(\App\Services\Reports\ReportQuery::safeText(null));
        $this->assertSame('', \App\Services\Reports\ReportQuery::safeText(''));
        $this->assertSame('Plain', \App\Services\Reports\ReportQuery::safeText('Plain'));
        foreach (['=1', '+1', '-1', '@x', "\tx", "\rx"] as $v) {
            $this->assertSame("'".$v, \App\Services\Reports\ReportQuery::safeText($v));
        }
    }

    public function test_sales_totals_empty_note_when_only_refunded_match(): void
    {
        $this->order('SA', [], Order::STATUS_REFUNDED);

        Livewire::actingAs($this->viewer())->test(Reports::class)
            ->set('statusFilter', Order::STATUS_REFUNDED)
            ->assertSee('No net sales for this filter');
    }

    public function test_export_forbidden_without_export_permission(): void
    {
        Excel::fake();
        $this->order('SA');

        Livewire::actingAs($this->viewer())->test(Reports::class)->call('export')->assertForbidden();
    }
}
