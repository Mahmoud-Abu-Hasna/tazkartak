<?php

namespace App\Console\Commands;

use App\Services\Images\ImageOptimizer;
use Illuminate\Console\Command;

/**
 * Regenerates responsive WebP/JPG variants + LQIP for the bundled event posters and rewrites
 * public/images/events/manifest.json. GD only. Safe to re-run.
 */
class OptimizeImages extends Command
{
    protected $signature = 'images:optimize {--dir=images/events : Directory under public/ to process}';

    protected $description = 'Generate responsive WebP/JPG variants, LQIP and manifest for bundled posters';

    public function handle(ImageOptimizer $optimizer): int
    {
        $rel = trim((string) $this->option('dir'), '/');
        $dir = public_path($rel);

        if (! is_dir($dir)) {
            $this->error("Directory not found: {$dir}");

            return self::FAILURE;
        }

        $sources = array_filter(
            glob($dir.'/*.{jpg,jpeg,png}', GLOB_BRACE) ?: [],
            fn ($f) => ! preg_match('/-(400|800|1200|lqip)\.[a-z]+$/i', basename($f))
        );
        sort($sources);

        $manifest = [];
        $failed = 0;

        foreach ($sources as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            try {
                $manifest[$base] = $optimizer->optimizeFile($file, $dir, $base, ImageOptimizer::DEFAULT_WIDTHS, ['path_prefix' => $rel.'/']);
                $this->line("  ok  {$base}");
            } catch (\Throwable $e) {
                $failed++;
                $this->warn("  skip {$base}: {$e->getMessage()}");
            }
        }

        file_put_contents(
            $dir.'/manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"
        );

        $this->info(count($manifest).' poster(s) optimized'.($failed ? ", {$failed} failed" : '').'. WebP: '.($optimizer->supportsWebp() ? 'yes' : 'no').'.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
