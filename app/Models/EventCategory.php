<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventCategory extends Model
{
    use Localizable;

    protected $fillable = ['parent_id', 'slug', 'name_ar', 'name_en', 'icon', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    /** Material Symbol for this category; single source of the generic fallback. */
    protected function displayIcon(): Attribute
    {
        return Attribute::get(fn () => $this->icon ?: 'confirmation_number');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeSubcategories(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * The ACTIVE browseable branch: itself plus its direct ACTIVE children when
     * top-level (strict 2-level tree), or just itself for a subcategory. Inactive
     * children drop out so a deactivated subcategory's events are hidden everywhere.
     * Single source of truth for parent-aware storefront filtering.
     *
     * @return array<int, int>
     */
    public function branchCategoryIds(): array
    {
        if (! $this->isParent()) {
            return [$this->id];
        }

        $children = $this->relationLoaded('children')
            ? $this->children->where('is_active', true)
            : $this->children()->where('is_active', true)->get(['id']);

        return [$this->id, ...$children->pluck('id')->all()];
    }

    public function isParent(): bool
    {
        return is_null($this->parent_id);
    }

    public function isSubcategory(): bool
    {
        return ! is_null($this->parent_id);
    }
}
