<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Livewire\Home;
use App\Livewire\Search;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BrowsingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function useCountry(string $code): void
    {
        app(CountryContext::class)->setCountry($code);
    }

    public function test_home_shows_only_the_active_country_events(): void
    {
        $this->useCountry('SA');

        Livewire::test(Home::class)
            ->assertSee('Voice of the Earth • Talal Maddah')
            ->assertDontSee('Dubai Music Night');

        $this->useCountry('AE');

        Livewire::test(Home::class)
            ->assertSee('Dubai Music Night')
            ->assertDontSee('Voice of the Earth • Talal Maddah');
    }

    public function test_category_page_filters_to_its_category_and_country(): void
    {
        $this->useCountry('SA');

        Livewire::test(Category::class, ['slug' => 'concerts'])
            ->assertSee('Voice of the Earth • Talal Maddah')
            ->assertDontSee('Saudi Classic'); // sports, different category
    }

    public function test_search_matches_within_the_active_country(): void
    {
        $this->useCountry('AE');

        Livewire::test(Search::class)
            ->set('q', 'Dubai')
            ->assertSee('Dubai Music Night');
    }

    public function test_search_shows_empty_state_for_no_matches(): void
    {
        $this->useCountry('SA');

        Livewire::test(Search::class)
            ->set('q', 'zzzz-nonexistent')
            ->assertSee(__('browse.search.empty_title', ['q' => 'zzzz-nonexistent']));
    }
}
