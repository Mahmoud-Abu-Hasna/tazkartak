<?php

namespace App\Livewire\Admin;

use App\Models\EventCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Categories extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-categories';

    public bool $showForm = false;
    #[Locked]
    public ?int $editingId = null;
    public string $form_slug = '';
    public string $form_name_ar = '';
    public string $form_name_en = '';
    public ?string $form_icon = null;
    public ?int $form_parent_id = null;
    public bool $form_is_active = true;
    public int $form_sort_order = 0;

    public function create(): void
    {
        $this->authorizeManage('manage-categories');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage('manage-categories');
        $c = EventCategory::findOrFail($id);

        $this->resetForm();
        $this->editingId = $c->id;
        $this->form_slug = $c->slug;
        $this->form_name_ar = $c->name_ar;
        $this->form_name_en = $c->name_en;
        $this->form_icon = $c->icon;
        $this->form_parent_id = $c->parent_id;
        $this->form_is_active = (bool) $c->is_active;
        $this->form_sort_order = (int) $c->sort_order;
        $this->showForm = true;
    }

    public function store(): void
    {
        $this->authorizeManage('manage-categories');

        $category = $this->editingId ? EventCategory::findOrFail($this->editingId) : null;

        $this->form_slug = strtolower(trim($this->form_slug));
        $this->form_parent_id = $this->form_parent_id ?: null;

        $v = $this->validate([
            'form_slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('event_categories', 'slug')->ignore($this->editingId)],
            'form_name_ar' => ['required', 'string', 'max:255'],
            'form_name_en' => ['required', 'string', 'max:255'],
            'form_icon' => ['nullable', 'string', 'max:100'],
            'form_parent_id' => ['nullable', 'integer', 'exists:event_categories,id'],
            'form_is_active' => ['boolean'],
            'form_sort_order' => ['integer', 'min:0'],
        ]);

        $this->guardHierarchy($category);

        $data = [
            'slug' => $v['form_slug'],
            'name_ar' => $v['form_name_ar'],
            'name_en' => $v['form_name_en'],
            'icon' => $v['form_icon'] ?: null,
            'parent_id' => $this->form_parent_id,
            'is_active' => (bool) $v['form_is_active'],
            'sort_order' => (int) $v['form_sort_order'],
        ];

        if ($category) {
            $category->update($data);
            session()->flash('updated_msg', __('admin.categories.updated_msg'));
        } else {
            EventCategory::create($data);
            session()->flash('created_msg', __('admin.categories.created_msg'));
        }

        $this->resetForm();
    }

    /** Alias so a form can post either name. */
    public function update(): void
    {
        $this->store();
    }

    /** Strict 2-level tree: parent must be top-level, not self, and a parent-of-others cannot become a child. */
    protected function guardHierarchy(?EventCategory $category): void
    {
        if ($this->form_parent_id === null) {
            return;
        }

        $parent = EventCategory::find($this->form_parent_id);

        $invalid = ! $parent
            || $parent->parent_id !== null
            || ($category && $parent->id === $category->id)
            || ($category && $category->children()->exists());

        if ($invalid) {
            $this->addError('form_parent_id', __('admin.categories.invalid_parent'));

            throw \Illuminate\Validation\ValidationException::withMessages([
                'form_parent_id' => __('admin.categories.invalid_parent'),
            ]);
        }
    }

    public function delete(int $id): void
    {
        $this->authorizeManage('manage-categories');
        $category = EventCategory::findOrFail($id);

        $blocked = DB::transaction(function () use ($category) {
            $locked = EventCategory::lockForUpdate()->find($category->id);
            if (! $locked) {
                return 'gone';
            }
            if ($locked->events()->exists()) {
                return 'has_events';
            }
            if ($locked->children()->exists()) {
                return 'has_children';
            }
            $locked->delete();

            return null;
        });

        if ($blocked === 'gone') {
            return;
        }

        if ($blocked) {
            session()->flash('error_msg', __('admin.categories.'.$blocked));
            session()->flash('error_key', $blocked);

            return;
        }

        if ($this->editingId === $category->id) {
            $this->resetForm();
        }
        session()->flash('deleted_msg', __('admin.categories.deleted_msg'));
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage('manage-categories');
        $c = EventCategory::findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
    }

    public function cancelForm(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form_slug', 'form_name_ar', 'form_name_en', 'form_icon', 'form_parent_id', 'form_is_active', 'form_sort_order']);
        $this->resetValidation();
    }

    public function render()
    {
        $tree = EventCategory::query()->topLevel()
            ->with('children')->withCount('events')
            ->orderBy('sort_order')->orderBy('id')->get();

        $parentOptions = EventCategory::query()->topLevel()
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->orderBy('sort_order')->orderBy('id')->get();

        return view('livewire.admin.categories', [
            'tree' => $tree,
            'parentOptions' => $parentOptions,
        ])->title(__('admin.categories.title'));
    }
}
