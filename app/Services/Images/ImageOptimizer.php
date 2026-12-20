<?php

namespace App\Services\Images;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * GD-based image optimiser (no shell-outs, prod-safe). Produces responsive WebP + progressive JPG
 * variants and a tiny LQIP placeholder. Rule: server supports WebP -> WebP, else the lightest
 * widely-supported format (JPG) at the same quality. Never upscales.
 */
class ImageOptimizer
{
    public const DEFAULT_WIDTHS = [400, 800, 1200];

    public const WEBP_QUALITY = 80;

    public const JPG_QUALITY = 78;

    public const LQIP_QUALITY = 40;

    public const LQIP_WIDTH = 24;

    public function supportsWebp(): bool
    {
        return function_exists('imagewebp');
    }

    /**
     * Generate variants for a file on disk into $outDir and return a manifest entry:
     * ['width','height','webp'=>[w=>rel],'jpg'=>[w=>rel],'lqip'=>data-uri]. Paths in the entry are
     * "<opts.path_prefix or ''><file>" (the command passes "images/events/").
     *
     * @param  array{quality?:int,webp_quality?:int,jpg_quality?:int,lqip_quality?:int,path_prefix?:string}  $opts
     */
    public function optimizeFile(string $absPath, string $outDir, string $baseName, array $widths = self::DEFAULT_WIDTHS, array $opts = []): array
    {
        $src = $this->load((string) @file_get_contents($absPath), $absPath);

        try {
            $prefix = $opts['path_prefix'] ?? '';
            [$webpQ, $jpgQ, $lqipQ] = $this->qualities($opts);
            $sw = imagesx($src);
            $sh = imagesy($src);

            if (! is_dir($outDir) && ! @mkdir($outDir, 0755, true) && ! is_dir($outDir)) {
                throw new RuntimeException("Cannot create {$outDir}");
            }

            $entry = ['width' => $sw, 'height' => $sh, 'webp' => [], 'jpg' => []];
            $done = [];
            foreach ($this->effectiveWidths($widths, $sw) as $w) {
                if (isset($done[$w])) {
                    continue;
                }
                $done[$w] = true;
                $img = $this->resize($src, $w);
                try {
                    if ($this->supportsWebp()) {
                        file_put_contents("{$outDir}/{$baseName}-{$w}.webp", $this->encode($img, 'webp', $webpQ));
                        $entry['webp'][(string) $w] = "{$prefix}{$baseName}-{$w}.webp";
                    }
                    file_put_contents("{$outDir}/{$baseName}-{$w}.jpg", $this->encode($img, 'jpg', $jpgQ));
                    $entry['jpg'][(string) $w] = "{$prefix}{$baseName}-{$w}.jpg";
                } finally {
                    $this->free($img, $src);
                }
            }

            $lqip = $this->encode($l = $this->resize($src, min(self::LQIP_WIDTH, $sw)), 'jpg', $lqipQ);
            $this->free($l, $src);
            file_put_contents("{$outDir}/{$baseName}-lqip.jpg", $lqip);
            $entry['lqip'] = 'data:image/jpeg;base64,'.base64_encode($lqip);

            return $entry;
        } finally {
            imagedestroy($src);
        }
    }

    /**
     * Convert one image to the best format and store it on a Storage disk.
     * Primary = WebP when supported (else JPG), at the requested quality (default 85).
     * opts: quality, jpg_fallback (bool, also write .jpg when primary is webp), max_width (downscale only),
     *       widths (array: also write responsive variants + "<base>.manifest.json" sibling), name (base name).
     *
     * @return array{path:string,format:string,fallback_path:?string,width:int,height:int,bytes:int,lqip:string,variants:?array}
     */
    public function storeOptimized(UploadedFile|string $file, string $disk, string $dir, array $opts = []): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $src = $this->load((string) @file_get_contents($path), $path);

        try {
            $q = (int) ($opts['quality'] ?? 85);
            $lqipQ = (int) ($opts['lqip_quality'] ?? self::LQIP_QUALITY);
            $fs = Storage::disk($disk);
            $dir = trim($dir, '/');
            $base = $opts['name'] ?? bin2hex(random_bytes(10));
            $rel = fn (string $f) => ($dir === '' ? '' : $dir.'/').$f;

            $main = $src;
            if (isset($opts['max_width']) && imagesx($src) > (int) $opts['max_width']) {
                $main = $this->resize($src, (int) $opts['max_width']);
            }

            $format = $this->supportsWebp() ? 'webp' : 'jpg';
            $bytes = $this->encode($main, $format, $q);
            $primary = $rel("{$base}.{$format}");
            $fs->put($primary, $bytes);

            $fallback = null;
            if ($format === 'webp' && ! empty($opts['jpg_fallback'])) {
                $fallback = $rel("{$base}.jpg");
                $fs->put($fallback, $this->encode($main, 'jpg', $q));
            }

            $w = imagesx($main);
            $h = imagesy($main);

            $lqipImg = $this->resize($src, min(self::LQIP_WIDTH, imagesx($src)));
            $lqip = 'data:image/jpeg;base64,'.base64_encode($this->encode($lqipImg, 'jpg', $lqipQ));
            $this->free($lqipImg, $src);

            $variants = null;
            if (! empty($opts['widths'])) {
                $variants = ['width' => $w, 'height' => $h, 'webp' => [], 'jpg' => [], 'lqip' => $lqip];
                foreach ($this->effectiveWidths((array) $opts['widths'], $w) as $vw) {
                    $img = $this->resize($main, $vw);
                    if ($this->supportsWebp()) {
                        $fs->put($p = $rel("{$base}-{$vw}.webp"), $this->encode($img, 'webp', $q));
                        $variants['webp'][(string) $vw] = $p;
                    }
                    $fs->put($p = $rel("{$base}-{$vw}.jpg"), $this->encode($img, 'jpg', $q));
                    $variants['jpg'][(string) $vw] = $p;
                    $this->free($img, $main);
                }
                $fs->put($rel("{$base}.manifest.json"), json_encode($variants, JSON_UNESCAPED_SLASHES));
            }

            if ($main !== $src) {
                imagedestroy($main);
            }

            return [
                'path' => $primary,
                'format' => $format,
                'fallback_path' => $fallback,
                'width' => $w,
                'height' => $h,
                'bytes' => strlen($bytes),
                'lqip' => $lqip,
                'variants' => $variants,
            ];
        } finally {
            imagedestroy($src);
        }
    }

    /** @return array{0:int,1:int,2:int} */
    private function qualities(array $opts): array
    {
        $q = isset($opts['quality']) ? (int) $opts['quality'] : null;

        return [
            (int) ($opts['webp_quality'] ?? $q ?? self::WEBP_QUALITY),
            (int) ($opts['jpg_quality'] ?? $q ?? self::JPG_QUALITY),
            (int) ($opts['lqip_quality'] ?? self::LQIP_QUALITY),
        ];
    }

    /** Requested widths, ascending, capped at the source width (no upscaling), deduped. */
    private function effectiveWidths(array $widths, int $sourceWidth): array
    {
        $out = [];
        foreach ($widths as $w) {
            $out[] = min((int) $w, $sourceWidth);
        }
        $out = array_values(array_unique(array_filter($out, fn ($w) => $w > 0)));
        sort($out);

        return $out;
    }

    private function load(string $bytes, string $path = ''): GdImage
    {
        if ($bytes !== '') {
            // Guard against decompression bombs: a tiny file can declare huge
            // pixel dimensions and OOM the GD decode. Reject before decoding so
            // the caller's fallback stores the original bytes instead of 500ing.
            $dim = @getimagesizefromstring($bytes);
            if ($dim && ($dim[0] * $dim[1]) > 40_000_000) {
                throw new RuntimeException('Image dimensions exceed the allowed limit'.($path ? ": {$path}" : ''));
            }
        }

        $img = $bytes === '' ? false : @imagecreatefromstring($bytes);
        if (! $img) {
            throw new RuntimeException('Unreadable or unsupported image'.($path ? ": {$path}" : ''));
        }

        // Preserve orientation: GD ignores EXIF, so apply it for JPEGs.
        if (function_exists('exif_read_data') && str_starts_with($bytes, "\xFF\xD8")) {
            $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
            $angle = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0 && ($rot = imagerotate($img, $angle, 0))) {
                imagedestroy($img);
                $img = $rot;
            }
        }

        imagepalettetotruecolor($img);

        return $img;
    }

    private function resize(GdImage $src, int $width): GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $width = max(1, min($width, $sw));
        $height = max(1, (int) round($sh * $width / $sw));

        $dst = imagecreatetruecolor($width, $height);
        // Flatten transparency onto white so JPG output is clean; WebP keeps looking identical.
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, $sw, $sh);

        return $dst;
    }

    private function encode(GdImage $img, string $format, int $quality): string
    {
        ob_start();
        if ($format === 'webp') {
            imagewebp($img, null, $quality);
        } else {
            imageinterlace($img, true);
            imagejpeg($img, null, $quality);
        }

        $bytes = (string) ob_get_clean();
        if ($bytes === '') {
            // Encoding failed (e.g. OOM mid-encode). Fail loudly so a zero-byte
            // file is never stored at a path the caller treats as valid.
            throw new RuntimeException("Failed to encode image as {$format}");
        }

        return $bytes;
    }

    /** Free a derived image (never the source it was derived from). */
    private function free(GdImage $img, GdImage $src): void
    {
        if ($img !== $src) {
            imagedestroy($img);
        }
    }
}
