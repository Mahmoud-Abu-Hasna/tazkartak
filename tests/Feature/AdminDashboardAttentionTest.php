<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardAttentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // The default seed includes showcase demo data (orders, payments, ledger, enquiries);
        // this test asserts exact counts/totals, so start from an empty transactional slate.
        \Illuminate\Support\Facades\DB::table('transactions')->delete();
        \Illuminate\Support\Facades\DB::table('payments')->delete();
        \Illuminate\Support\Facades\DB::table('order_items')->delete();
        \Illuminate\Support\Facades\DB::table('orders')->delete();
        $this->app->setLocale('en');
    }

    public function test_attention_queue_lists_pending_manual_payments_and_outstanding_refunds_with_links(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();

        // Clean slate: neither tile shows.
        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertDontSee(__('admin.dashboard.attention_manual'))
            ->assertDontSee(__('admin.dashboard.attention_refunds'));

        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $order = app(OrderService::class)->reserve($listing, User::factory()->create(['is_buyer' => true]));
        Payment::create([
            'order_id' => $order->id, 'gateway' => 'manual', 'method_code' => 'bank_transfer',
            'amount_minor' => $order->total_minor, 'currency' => $order->currency,
            'status' => Payment::STATUS_PENDING_REVIEW,
        ]);
        Transaction::create([
            'order_id' => $order->id, 'user_id' => $order->buyer_id, 'type' => Transaction::TYPE_REFUND,
            'amount_minor' => 12345, 'currency' => $order->currency, 'status' => Transaction::STATUS_PENDING,
        ]);

        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertSee(__('admin.dashboard.attention_manual'))
            ->assertSee(__('admin.dashboard.attention_refunds'))
            ->assertSee(route('admin.manual-payments'), false)
            ->assertSee(route('admin.refunds'), false)
            ->assertViewHas('pendingManualPayments', 1)
            ->assertSee(\App\Support\Money::of(12345, $order->currency)->format());
    }
}
