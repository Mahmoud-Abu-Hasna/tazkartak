<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use Localizable;

    protected $fillable = [
        'event_category_id', 'venue_id', 'country_id', 'slug',
        'title_ar', 'title_en', 'description_ar', 'description_en',
        'team_a_ar', 'team_a_en', 'team_b_ar', 'team_b_en',
        'poster_path', 'starts_at', 'doors_open_at', 'status', 'is_featured',
        'is_derby', 'result_a', 'result_b', 'layout_key',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'doors_open_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_derby' => 'boolean',
        'cancelled_at' => 'datetime',
        'result_a' => 'integer',
        'result_b' => 'integer',
    ];

    /** How this event's seat map renders (see SeatMapResolver). */
    public function resolvedSeatMap(): array
    {
        return \App\Support\SeatMap\SeatMapResolver::resolve($this);
    }

    /**
     * The layout template that effectively applies to this event — its own
     * layout_key, else the venue default — or null when neither is a valid
     * template. Template events keep event_sectors.shape = null, so this is the
     * single gate for "should bowl geometry be (re)generated for this event?".
     */
    public function effectiveLayoutKey(): ?string
    {
        $key = $this->layout_key ?: $this->venue?->default_layout_key;

        return $key && \App\Support\SeatMap\TemplateRegistry::has($key) ? $key : null;
    }

    /** True once a played sports match has a recorded final score. */
    public function hasResult(): bool
    {
        return $this->result_a !== null && $this->result_b !== null;
    }

    /** Final score as "A – B" (locale-neutral), or null if not played/recorded. */
    public function scoreline(): ?string
    {
        return $this->hasResult() ? $this->result_a.' – '.$this->result_b : null;
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn () => $this->localized('title'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn () => $this->localized('description'));
    }

    /** Match display: "Team A ضد Team B" (never an × symbol). */
    protected function matchTitle(): Attribute
    {
        return Attribute::get(function () {
            $a = $this->localized('team_a');
            $b = $this->localized('team_b');

            if (! $a || ! $b) {
                return $this->title;
            }

            $vs = app()->getLocale() === 'ar' ? 'ضد' : 'vs';

            return "{$a} {$vs} {$b}";
        });
    }

    /**
     * Public URL for the event poster. Supports an absolute URL, a bundled
     * public asset path ("images/..."), or a path on the public storage disk.
     * Returns null when no poster is set (caller renders a gradient fallback).
     */
    public function posterUrl(): ?string
    {
        if (! $this->poster_path) {
            return null;
        }

        if (str_starts_with($this->poster_path, 'http://') || str_starts_with($this->poster_path, 'https://')) {
            return $this->poster_path;
        }

        if (str_starts_with($this->poster_path, 'images/')) {
            return asset($this->poster_path);
        }

        return \Illuminate\Support\Facades\Storage::url($this->poster_path);
    }

    /** Decoded bundled-poster manifest, memoised per process (reset via flushPosterManifestCache()). */
    private static ?array $posterManifest = null;

    public static function flushPosterManifestCache(): void
    {
        self::$posterManifest = null;
    }

    private static function bundledPosterManifest(): array
    {
        if (self::$posterManifest === null) {
            $file = public_path('images/events/manifest.json');
            $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
            self::$posterManifest = is_array($data) ? $data : [];
        }

        return self::$posterManifest;
    }

    /**
     * Responsive poster data for <x-responsive-poster>, or null when there is no poster.
     * Shape: ['src'=>string,'width'=>?int,'height'=>?int,'webp'=>[w=>url],'jpg'=>[w=>url],'lqip'=>?string].
     * Degrades to src-only (empty webp/jpg, null lqip) for absolute URLs or when no variants exist.
     * Never throws on a missing manifest/variant.
     */
    public function posterResponsive(): ?array
    {
        $src = $this->posterUrl();
        if ($src === null) {
            return null;
        }

        $result = ['src' => $src, 'width' => null, 'height' => null, 'webp' => [], 'jpg' => [], 'lqip' => null];
        $path = (string) $this->poster_path;

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $result;
        }

        try {
            if (str_starts_with($path, 'images/')) {
                $entry = self::bundledPosterManifest()[pathinfo($path, PATHINFO_FILENAME)] ?? null;
                $url = fn (string $p) => asset($p);
            } else {
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                $manifestPath = pathinfo($path, PATHINFO_DIRNAME) === '.' ? '' : pathinfo($path, PATHINFO_DIRNAME).'/';
                $manifestPath .= pathinfo($path, PATHINFO_FILENAME).'.manifest.json';
                $entry = $disk->exists($manifestPath) ? json_decode((string) $disk->get($manifestPath), true) : null;
                $url = fn (string $p) => \Illuminate\Support\Facades\Storage::url($p);
            }
        } catch (\Throwable) {
            return $result;
        }

        if (! is_array($entry)) {
            return $result;
        }

        foreach (['webp', 'jpg'] as $fmt) {
            foreach ((array) ($entry[$fmt] ?? []) as $w => $p) {
                $result[$fmt][(int) $w] = $url((string) $p);
            }
        }
        $result['width'] = isset($entry['width']) ? (int) $entry['width'] : null;
        $result['height'] = isset($entry['height']) ? (int) $entry['height'] : null;
        $result['lqip'] = is_string($entry['lqip'] ?? null) ? $entry['lqip'] : null;

        return $result;
    }

    public function posterLqip(): ?string
    {
        return $this->posterResponsive()['lqip'] ?? null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function sectors(): HasMany
    {
        return $this->hasMany(EventSector::class)->orderBy('sort_order');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Published AND not cancelled (cancelled events drop out of every storefront/sell query). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNull('cancelled_at');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** Stamp the cancellation (idempotent: keeps the original timestamp). */
    public function markCancelled(): void
    {
        if (! $this->isCancelled()) {
            $this->forceFill(['cancelled_at' => now()])->save();
        }
    }

    // Deliberate asymmetry: the sell wizard/search use strict upcoming() (starts_at >= now), while
    // checkout allows app.checkout_event_grace_hours of grace via checkoutWindowClosed(), so an
    // in-progress event is no longer listable/searchable but is still purchasable during the grace.
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<', now());
    }

    public function isPast(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isPast();
    }

    /**
     * True once the event has started AND the configured in-progress grace window has elapsed,
     * after which no new purchase may be made for it.
     */
    public function checkoutWindowClosed(): bool
    {
        return $this->starts_at !== null
            && now()->greaterThan($this->starts_at->copy()->addHours((int) config('app.checkout_event_grace_hours', 3)));
    }

    /**
     * Cheapest entry price for the event: the lowest accepted resale listing,
     * falling back to the lowest sector base price. Null when nothing is priced.
     */
    public function priceFrom(): ?Money
    {
        $minor = $this->listings()
            ->where('status', Listing::STATUS_ACCEPTED)
            ->min('price_minor');

        $minor ??= $this->sectors()->min('base_price_minor');

        if ($minor === null) {
            return null;
        }

        return Money::of((int) $minor, $this->country?->currency_code ?? config('app.default_currency', 'SAR'));
    }
}
