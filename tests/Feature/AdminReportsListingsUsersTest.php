<?php

namespace Tests\Feature;

use App\Exports\ListingsReportExport;
use App\Exports\UsersReportExport;
use App\Livewire\Admin\Reports;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** P5.3: Listings + Users/Sellers reports — preview, per-currency money, filters, xlsx export. */
class AdminReportsListingsUsersTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        foreach (['transactions', 'payments', 'order_items', 'orders', 'listings'] as $t) {
            DB::table($t)->delete();
        }
        $this->event = Event::firstOrFail();
        $this->app->setLocale('en');
    }

    protected function adminWith(array $permissions): User
    {
        $u = User::factory()->create(['is_admin' => true, 'name' => 'Admin Viewer']);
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

    protected function seller(string $name, array $attrs = []): User
    {
        return User::factory()->create($attrs + ['name' => $name, 'is_seller' => true, 'is_buyer' => false, 'is_admin' => false]);
    }

    protected function sector(string $code): EventSector
    {
        return EventSector::create([
            'event_id' => $this->event->id, 'code' => $code, 'name_ar' => $code, 'name_en' => $code,
            'base_price_minor' => 10000, 'capacity' => 100, 'sort_order' => 99,
        ]);
    }

    protected function listing(User $seller, string $currency, int $price, string $status = Listing::STATUS_ACCEPTED, array $extra = [], ?EventSector $sector = null, int $qty = 1): Listing
    {
        return Listing::create($extra + [
            'event_id' => $this->event->id,
            'event_sector_id' => ($sector ?? $this->event->sectors()->firstOrFail())->id,
            'seller_id' => $seller->id, 'quantity' => $qty, 'price_minor' => $price,
            'currency' => $currency, 'status' => $status,
        ]);
    }

    /** A sale of $listing for its price in its currency (net order status by default). */
    protected function sale(Listing $l, string $status = Order::STATUS_PAID): Order
    {
        $this->seq++;
        $country = Country::where('currency_code', $l->currency)->first() ?? Country::firstOrFail();
        $o = Order::create([
            'order_number' => 'LU-'.$this->seq, 'buyer_id' => User::factory()->create()->id,
            'country_id' => $country->id, 'currency' => $l->currency,
            'subtotal_minor' => $l->price_minor, 'discount_minor' => 0, 'vat_minor' => 0,
            'service_fee_minor' => 0, 'total_minor' => $l->price_minor, 'status' => $status,
        ]);
        OrderItem::create([
            'order_id' => $o->id, 'listing_id' => $l->id, 'seller_id' => $l->seller_id, 'quantity' => 1,
            'unit_price_minor' => $l->price_minor, 'line_total_minor' => $l->price_minor, 'currency' => $l->currency,
        ]);

        return $o;
    }

    public function test_listing_totals_per_currency_never_cross(): void
    {
        $s = $this->seller('Seller A');
        $this->listing($s, 'SAR', 10000);
        $this->listing($s, 'SAR', 5000, Listing::STATUS_PENDING, [], null, 2);
        $this->listing($s, 'AED', 99900);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'listings');
        $t = $c->viewData('listingsTotals');

        $this->assertSame(['AED', 'SAR'], array_keys($t));
        $this->assertSame(2, $t['SAR']['count']);
        $this->assertSame(20000, $t['SAR']['value']->minor); // 10000*1 + 5000*2
        $this->assertSame('SAR', $t['SAR']['value']->currency);
        $this->assertSame(1, $t['AED']['count']);
        $this->assertSame(99900, $t['AED']['value']->minor);
        $this->assertSame(5000 * 2, $t['SAR']['by_status']['pending_review']['value']->minor);
        $c->assertSee('data-testid="listings-table"', false)
            ->assertSee('data-currency="SAR"', false)->assertSee('data-currency="AED"', false);
    }

    public function test_sector_code_comes_from_event_sectors_single_source(): void
    {
        $sector = $this->sector('ZZ9');
        $l = $this->listing($this->seller('Seller B'), 'SAR', 1000, Listing::STATUS_ACCEPTED, [], $sector);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'listings');
        $c->assertSee('ZZ9');
        $this->assertSame('ZZ9', $c->viewData('rows')->first()->sector->code);

        // Rename the code in event_sectors: report follows (no copy stored on the listing).
        $sector->update(['code' => 'ZZ8']);
        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'listings');
        $c->assertSee('ZZ8')->assertDontSee('ZZ9');

        $row = (new ListingsReportExport(new \App\Services\Reports\ReportFilters))->sheets()[0]->array()[0];
        $this->assertSame('ZZ8', $row[2]);
        $this->assertSame($l->id, $row[0]);
    }

    public function test_listings_status_filter_narrows_and_review_info_renders(): void
    {
        $reviewer = User::factory()->create(['name' => 'Reviewer Rita']);
        $s = $this->seller('Seller C');
        $pending = $this->listing($s, 'SAR', 1000, Listing::STATUS_PENDING);
        $accepted = $this->listing($s, 'SAR', 2000, Listing::STATUS_ACCEPTED, ['reviewed_by' => $reviewer->id, 'reviewed_at' => '2026-02-03 10:00:00']);
        $rejected = $this->listing($s, 'SAR', 3000, Listing::STATUS_REJECTED, ['reviewed_by' => $reviewer->id, 'reviewed_at' => '2026-02-04 10:00:00', 'rejection_reason' => 'x']);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'listings');
        $ids = fn () => $c->viewData('rows')->pluck('id')->sort()->values()->all();
        $this->assertSame(collect([$pending, $accepted, $rejected])->pluck('id')->sort()->values()->all(), $ids());

        $c->set('statusFilter', Listing::STATUS_REJECTED);
        $this->assertSame([$rejected->id], $ids());
        $c->assertSee('Reviewer Rita')->assertSee('2026-02-04')->assertSee('Reviewed - rejected');
        $this->assertSame(1, $c->viewData('listingsTotals')['SAR']['count']);

        $c->set('statusFilter', Listing::STATUS_PENDING);
        $this->assertSame([$pending->id], $ids());
        $c->assertSee('Awaiting review');
    }

    public function test_users_volume_is_per_currency_and_counts_are_right(): void
    {
        $s = $this->seller('Vol Seller');
        $a = $this->listing($s, 'SAR', 10000);
        $b = $this->listing($s, 'SAR', 5000);
        $d = $this->listing($s, 'AED', 77700);
        $this->listing($s, 'SAR', 1, Listing::STATUS_PENDING); // never sold
        foreach ([$a, $b, $d] as $l) {
            $l->update(['status' => Listing::STATUS_SOLD]);
        }
        $this->sale($a);
        $this->sale($b, Order::STATUS_RELEASED);
        $this->sale($d);
        $refunded = $this->listing($s, 'SAR', 999999, Listing::STATUS_SOLD);
        $this->sale($refunded, Order::STATUS_REFUNDED); // excluded from volume

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'users')->set('search', 'Vol Seller');
        $row = $c->viewData('rows')->first();
        $this->assertSame(5, $row->listings_count);
        $this->assertSame(4, $row->sold_listings_count);

        $vol = $c->viewData('volumes')[$row->id];
        $this->assertSame(['AED' => 77700, 'SAR' => 15000], $vol);

        $c->assertSee('data-testid="users-table"', false)
            ->assertSee('data-volume-currency="SAR"', false)->assertSee('data-volume-currency="AED"', false);

        $totals = $c->viewData('usersTotals');
        $this->assertSame(1, $totals['registrations']);
        $this->assertSame(1, $totals['sellers']);
        $this->assertSame(15000, $totals['volume']['SAR']->minor);
        $this->assertSame(77700, $totals['volume']['AED']->minor);
        $this->assertSame('AED', $totals['volume']['AED']->currency);
    }

    public function test_users_registration_date_and_role_filters_narrow(): void
    {
        $old = $this->seller('Zed Old', ['created_at' => '2026-01-10 10:00:00']);
        $new = $this->seller('Zed New', ['created_at' => '2026-03-10 10:00:00']);
        $buyer = User::factory()->create(['name' => 'Zed Buyer', 'is_buyer' => true, 'is_seller' => false, 'is_admin' => false, 'created_at' => '2026-03-11 10:00:00']);

        $c = Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', 'users')->set('search', 'Zed');
        $ids = fn () => $c->viewData('rows')->pluck('id')->sort()->values()->all();
        $this->assertSame(collect([$old, $new, $buyer])->pluck('id')->sort()->values()->all(), $ids());

        $c->set('dateFrom', '2026-03-01');
        $this->assertSame(collect([$new, $buyer])->pluck('id')->sort()->values()->all(), $ids());
        $c->set('dateTo', '2026-03-10');
        $this->assertSame([$new->id], $ids());
        $c->set('dateFrom', '')->set('dateTo', '');

        $c->set('typeFilter', 'seller');
        $this->assertSame(collect([$old, $new])->pluck('id')->sort()->values()->all(), $ids());
        $this->assertSame(2, $c->viewData('usersTotals')['sellers']);
        $c->set('typeFilter', 'buyer');
        $this->assertSame([$buyer->id], $ids());
        $this->assertSame(0, $c->viewData('usersTotals')['sellers']);
    }

    public function test_listings_export_one_sheet_per_currency_numeric_money(): void
    {
        Excel::fake();
        $s = $this->seller('Exp Seller');
        $this->listing($s, 'SAR', 12345, Listing::STATUS_ACCEPTED, [], null, 2);
        $this->listing($s, 'AED', 5000);

        Livewire::actingAs($this->exporter())->test(Reports::class)->set('tab', 'listings')->call('export');

        Excel::assertDownloaded('listings-report-'.now()->toDateString().'.xlsx', function (ListingsReportExport $e) {
            $sheets = $e->sheets();
            $this->assertSame(['AED', 'SAR'], array_map(fn ($s) => $s->title(), $sheets));
            $this->assertSame('Currency', $sheets[1]->headings()[5]);
            $sar = $sheets[1]->array();
            $this->assertCount(3, $sar); // listing + blank + totals
            $this->assertSame('SAR', $sar[0][5]);
            $this->assertEquals(123.45, $sar[0][7]);
            $this->assertEquals(246.9, $sar[0][8]);
            foreach ([7, 8] as $col) {
                $this->assertFalse(is_string($sar[0][$col]));
            }
            $this->assertFalse(is_string($sar[2][8]));
            $this->assertSame('SAR', $sar[2][5]);
            $this->assertEquals(246.9, $sar[2][8]); // AED never leaks into the SAR total
            $this->assertSame('#,##0.00', $sheets[1]->columnFormats()['H']);
            $this->assertSame('AED', $sheets[0]->array()[0][5]);

            return true;
        });
    }

    public function test_users_export_per_currency_sheets_and_no_sales_sheet(): void
    {
        Excel::fake();
        $both = $this->seller('Qx Both');
        $none = $this->seller('Qx Idle');
        $this->sale($this->listing($both, 'SAR', 10000, Listing::STATUS_SOLD));
        $this->sale($this->listing($both, 'AED', 20000, Listing::STATUS_SOLD));

        Livewire::actingAs($this->exporter())->test(Reports::class)->set('tab', 'users')
            ->set('search', 'Qx')->call('export');

        Excel::assertDownloaded('users-report-'.now()->toDateString().'.xlsx', function (UsersReportExport $e) {
            $sheets = $e->sheets();
            $this->assertSame(['AED', 'SAR', 'No sales'], array_map(fn ($s) => $s->title(), $sheets));
            $this->assertSame('Currency', $sheets[0]->headings()[6]);

            $sar = $sheets[1]->array();
            $this->assertCount(3, $sar); // Both Seller + blank + totals
            $this->assertSame('Qx Both', $sar[0][0]);
            $this->assertSame('SAR', $sar[0][6]);
            $this->assertEquals(100.0, $sar[0][7]);
            $this->assertFalse(is_string($sar[0][7]));
            $this->assertEquals(100.0, $sar[2][7]);
            $this->assertEquals(200.0, $sheets[0]->array()[0][7]);
            $this->assertSame('#,##0.00', $sheets[1]->columnFormats()['H']);

            $idle = $sheets[2]->array();
            $this->assertCount(1, $idle);
            $this->assertSame('Qx Idle', $idle[0][0]);
            $this->assertSame('', $idle[0][6]);
            $this->assertEquals(0, $idle[0][7]);

            return true;
        });
    }

    public function test_users_and_listings_exports_neutralize_formula_injection(): void
    {
        Excel::fake();
        $evil = '=HYPERLINK("http://evil","x")';
        $s = $this->seller($evil, ['email' => 'plus@example.com']);
        $sector = $this->sector('=SUM(A1)');
        $this->sale($this->listing($s, 'SAR', 10000, Listing::STATUS_SOLD, [], $sector));

        Livewire::actingAs($this->exporter())->test(Reports::class)->set('tab', 'users')->call('export');
        Excel::assertDownloaded('users-report-'.now()->toDateString().'.xlsx', function (UsersReportExport $e) use ($evil) {
            $row = collect($e->sheets())->first(fn ($sh) => $sh->title() === 'SAR')->array()[0];
            $this->assertSame("'".$evil, $row[0]);
            $this->assertEquals(100.0, $row[7]);
            $this->assertFalse(is_string($row[7]));

            return true;
        });

        $row = collect((new ListingsReportExport(new \App\Services\Reports\ReportFilters))->sheets())
            ->first(fn ($sh) => $sh->title() === 'SAR')->array();
        $found = collect($row)->first(fn ($r) => $r[2] === "'=SUM(A1)");
        $this->assertNotNull($found);
        $this->assertSame("'".$evil, $found[3]);
        $this->assertFalse(is_string($found[7]));
    }

    public function test_export_forbidden_without_export_permission_on_new_tabs(): void
    {
        Excel::fake();
        foreach (['listings', 'users'] as $tab) {
            Livewire::actingAs($this->viewer())->test(Reports::class)->call('setTab', $tab)->call('export')->assertForbidden();
        }
    }
}
