<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Services\Images\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventPosterResponsiveTest extends TestCase
{
    public function test_manifest_backed_poster_returns_variants_and_lqip(): void
    {
        $r = (new Event(['poster_path' => 'images/events/event-hilal-ahli.jpg']))->posterResponsive();

        $this->assertSame(asset('images/events/event-hilal-ahli.jpg'), $r['src']);
        $this->assertSame(1200, $r['width']);
        $this->assertSame(655, $r['height']);
        $this->assertSame([400, 800, 1200], array_keys($r['webp']));
        $this->assertSame([400, 800, 1200], array_keys($r['jpg']));
        $this->assertSame(asset('images/events/event-hilal-ahli-800.webp'), $r['webp'][800]);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $r['lqip']);
        $this->assertSame($r['lqip'], (new Event(['poster_path' => 'images/events/event-hilal-ahli.jpg']))->posterLqip());
    }

    public function test_absolute_url_and_unknown_base_degrade_to_src_only(): void
    {
        foreach (['https://cdn.example.com/p.jpg' => 'https://cdn.example.com/p.jpg', 'images/events/nope.jpg' => asset('images/events/nope.jpg')] as $path => $src) {
            $r = (new Event(['poster_path' => $path]))->posterResponsive();
            $this->assertSame($src, $r['src']);
            $this->assertSame([], $r['webp']);
            $this->assertSame([], $r['jpg']);
            $this->assertNull($r['lqip']);
        }
    }

    public function test_storage_path_without_manifest_degrades(): void
    {
        Storage::fake('public');
        $r = (new Event(['poster_path' => 'posters/x.webp']))->posterResponsive();
        $this->assertSame([], $r['webp']);
        $this->assertNull($r['lqip']);
    }

    public function test_no_poster_returns_null(): void
    {
        $this->assertNull((new Event)->posterResponsive());
        $this->assertNull((new Event)->posterLqip());
    }

    public function test_uploaded_poster_with_sibling_manifest_resolves(): void
    {
        Storage::fake('public');
        $res = app(ImageOptimizer::class)->storeOptimized(
            UploadedFile::fake()->image('p.png', 1000, 500), 'public', 'posters', ['widths' => [400, 800, 1600], 'name' => 'abc']
        );

        $this->assertSame('posters/abc.webp', $res['path']);
        $r = (new Event(['poster_path' => $res['path']]))->posterResponsive();
        $this->assertSame(1000, $r['width']);
        $this->assertSame([400, 800, 1000], array_keys($r['webp'])); // 1600 capped, no upscale
        $this->assertNotNull($r['lqip']);
    }

    public function test_optimize_file_never_upscales_and_matches_schema(): void
    {
        $dir = sys_get_temp_dir().'/imgopt_'.uniqid();
        mkdir($dir);
        $src = $dir.'/small.jpg';
        imagejpeg(imagecreatetruecolor(500, 250), $src);

        $e = app(ImageOptimizer::class)->optimizeFile($src, $dir, 'small', [400, 800, 1200], ['path_prefix' => 'x/']);

        $this->assertSame(['width', 'height', 'webp', 'jpg', 'lqip'], array_keys($e));
        $this->assertSame([400, 500], array_keys($e['jpg']));
        $this->assertFileExists($dir.'/small-lqip.jpg');
        array_map('unlink', glob($dir.'/*'));
        rmdir($dir);
    }
}
