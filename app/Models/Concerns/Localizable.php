<?php

namespace App\Models\Concerns;

/**
 * Resolves a bilingual attribute pair (`{base}_ar` / `{base}_en`) to the active locale,
 * falling back to the configured fallback locale. Models expose virtual accessors
 * (e.g. a `name` Attribute) built on top of this.
 */
trait Localizable
{
    public function localized(string $base): ?string
    {
        $locale = app()->getLocale();
        $fallback = config('app.fallback_locale');

        return $this->{$base.'_'.$locale}
            ?? $this->{$base.'_'.$fallback}
            ?? null;
    }
}
