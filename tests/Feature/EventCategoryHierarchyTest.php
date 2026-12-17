<?php

namespace Tests\Feature;

use App\Models\EventCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $slug, ?int $parentId = null): EventCategory
    {
        return EventCategory::create([
            'parent_id' => $parentId,
            'slug' => $slug,
            'name_ar' => $slug.'-ar',
            'name_en' => $slug.'-en',
            'icon' => 'sports_soccer',
        ]);
    }

    public function test_parent_child_relations_and_scopes(): void
    {
        $parent = $this->make('sports');
        $a = $this->make('football', $parent->id);
        $b = $this->make('basketball', $parent->id);

        $this->assertCount(2, $parent->children);
        $this->assertTrue($a->parent->is($parent));
        $this->assertTrue($b->parent->is($parent));

        $top = EventCategory::topLevel()->pluck('id');
        $this->assertTrue($top->contains($parent->id));
        $this->assertFalse($top->contains($a->id));

        $subs = EventCategory::subcategories()->pluck('id');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $subs->all());

        $this->assertTrue($parent->isParent());
        $this->assertTrue($a->isSubcategory());
    }

    public function test_deleting_parent_nulls_children_parent_id(): void
    {
        $parent = $this->make('sports');
        $child = $this->make('football', $parent->id);

        $parent->delete();

        $this->assertNull($child->fresh()->parent_id);
    }
}
