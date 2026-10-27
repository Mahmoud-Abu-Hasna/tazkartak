<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaAuditTest extends TestCase
{
    use RefreshDatabase;

    /** Flatten a nested array to dot-notation keys. */
    protected function flatten(array $arr, string $prefix = ''): array
    {
        $keys = [];
        foreach ($arr as $k => $v) {
            $key = $prefix === '' ? (string) $k : "$prefix.$k";
            if (is_array($v)) {
                $keys = array_merge($keys, $this->flatten($v, $key));
            } else {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    public function test_ui_lang_files_have_identical_keys_in_ar_and_en(): void
    {
        // App-authored UI files (validation/passwords intentionally augment the framework).
        $files = ['auth', 'dashboard', 'layout', 'browse', 'event', 'sell', 'checkout', 'pages', 'admin'];

        foreach ($files as $file) {
            $ar = require base_path("lang/ar/{$file}.php");
            $en = require base_path("lang/en/{$file}.php");

            $arKeys = $this->flatten($ar);
            $enKeys = $this->flatten($en);
            sort($arKeys);
            sort($enKeys);

            $this->assertSame($arKeys, $enKeys, "lang/{$file}.php keys differ between ar and en");
        }
    }

    public function test_no_identity_verification_copy_in_views_or_lang(): void
    {
        $forbidden = ['نفاذ', 'Nafath', 'nafath', 'الهوية الوطنية', 'national id', 'National ID'];
        $offenders = [];

        foreach ([resource_path('views'), base_path('lang')] as $root) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (! $file->isFile() || ! in_array($file->getExtension(), ['php', 'blade'], true)) {
                    continue;
                }
                $contents = file_get_contents($file->getPathname());
                foreach ($forbidden as $needle) {
                    if (str_contains($contents, $needle)) {
                        $offenders[] = $file->getPathname().' :: '.$needle;
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Identity-verification copy found:\n".implode("\n", $offenders));
    }

    public function test_locale_switch_persists_and_flips_direction(): void
    {
        $this->seed();

        // Default locale is Arabic → RTL.
        $this->get('/')->assertSee('dir="rtl"', false);

        // Switch to English → persists in session → LTR.
        $this->get(route('locale.switch', 'en'));
        $this->get('/')->assertSee('dir="ltr"', false)->assertSee('lang="en"', false);

        // Back to Arabic.
        $this->get(route('locale.switch', 'ar'));
        $this->get('/')->assertSee('dir="rtl"', false);
    }
}
