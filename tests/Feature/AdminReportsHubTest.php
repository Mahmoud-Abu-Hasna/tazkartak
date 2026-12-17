<?php

namespace Tests\Feature;

use App\Livewire\Admin\Reports;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** P5.1: reports hub shell — tabs, filters, permission gating (no real queries yet). */
class AdminReportsHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function adminWith(array $permissions): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->givePermissionTo($permissions);

        return $u;
    }

    public function test_viewer_loads_page_and_sees_four_tabs(): void
    {
        $this->actingAs($this->adminWith(['view-reports']))
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Sales')->assertSee('Escrow')->assertSee('Listings')->assertSee('Users');
    }

    public function test_user_without_view_reports_is_forbidden(): void
    {
        $this->actingAs($this->adminWith(['view-dashboard']))
            ->get(route('admin.reports'))
            ->assertForbidden();
    }

    public function test_tab_switching_and_invalid_tab_ignored(): void
    {
        $c = Livewire::actingAs($this->adminWith(['view-reports']))->test(Reports::class)
            ->assertSet('tab', 'sales');

        foreach (['escrow', 'listings', 'users', 'sales'] as $t) {
            $c->call('setTab', $t)->assertSet('tab', $t);
        }

        $c->call('setTab', 'escrow')->call('setTab', 'bogus')->assertSet('tab', 'escrow');

        Livewire::withQueryParams(['tab' => 'bogus'])->actingAs($this->adminWith(['view-reports']))
            ->test(Reports::class)->assertSet('tab', 'sales');
    }

    public function test_export_button_hidden_without_export_permission(): void
    {
        Livewire::actingAs($this->adminWith(['view-reports']))->test(Reports::class)
            ->assertDontSee('data-testid="reports-export"', false);
    }

    public function test_export_button_visible_with_export_permission(): void
    {
        Livewire::actingAs($this->adminWith(['view-reports', 'export-reports']))->test(Reports::class)
            ->assertSee('data-testid="reports-export"', false);
    }

    public function test_export_action_forbidden_without_permission(): void
    {
        Livewire::actingAs($this->adminWith(['view-reports']))->test(Reports::class)
            ->call('export')
            ->assertForbidden();
    }
}
