<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaDescriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function description(string $html): string
    {
        $this->assertMatchesRegularExpression('/<meta name="description" content="([^"]+)"/', $html);
        preg_match('/<meta name="description" content="([^"]+)"/', $html, $m);

        return html_entity_decode($m[1]);
    }

    public function test_home_has_meta_description(): void
    {
        $desc = $this->description($this->get('/')->assertOk()->getContent());
        $this->assertGreaterThan(20, mb_strlen($desc));
    }

    public function test_event_description_contains_event_name(): void
    {
        $event = Event::where('title_en', 'Saudi Classic')->firstOrFail();
        $html = $this->get('/events/'.$event->slug)->assertOk()->getContent();
        $desc = $this->description($html);

        $this->assertGreaterThan(20, mb_strlen($desc));
        $this->assertStringContainsString($event->matchTitle, $desc);
    }
}
