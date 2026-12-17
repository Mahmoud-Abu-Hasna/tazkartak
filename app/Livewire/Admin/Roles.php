<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.admin')]
class Roles extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'manage-roles';

    /** Roles that can never be deleted (super_admin backs the Gate::before bypass; staff is the default). */
    protected const UNDELETABLE = [User::SUPER_ADMIN_ROLE, User::DEFAULT_STAFF_ROLE];

    /** Permissions only a super_admin may place into a role (escalation bootstrap). */
    protected const SUPER_ONLY_PERMISSIONS = ['manage-roles', 'manage-staff'];

    public bool $showForm = false;
    #[Locked]
    public ?int $editingId = null;
    #[Locked]
    public bool $readOnly = false;
    /** System roles (super_admin/staff) cannot be renamed. */
    #[Locked]
    public bool $nameLocked = false;
    /** Permissions on the edited role the actor may not grant; kept intact on save (never client-writable). */
    #[Locked]
    public array $preservedPermissions = [];
    public string $form_name = '';
    /** @var array<int,string> */
    public array $selectedPermissions = [];

    protected function isSuper(): bool
    {
        return (bool) Auth::user()?->hasRole('super_admin');
    }

    /** @return array<int,string> permission names the actor holds (direct + via roles). */
    protected function heldPermissions(): array
    {
        return Auth::user()->getAllPermissions()->where('guard_name', 'web')->pluck('name')->values()->all();
    }

    /**
     * Permission names the current actor may grant. Subset rule: a non-super actor can only grant
     * permissions they hold themselves, minus the super-only ones. super_admin may grant everything.
     */
    protected function assignablePermissions(): array
    {
        if ($this->isSuper()) {
            return Permission::query()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        }

        $names = array_values(array_diff($this->heldPermissions(), self::SUPER_ONLY_PERMISSIONS));
        sort($names);

        return $names;
    }

    /** Role permissions the actor is not allowed to grant (kept intact, hidden from the form). */
    protected function restrictedFor(Role $role): array
    {
        return array_values(array_diff($role->permissions->pluck('name')->all(), $this->assignablePermissions()));
    }

    /** A non-super actor may not touch a role that carries any permission they do not hold themselves. */
    protected function guardRoleSubset(Role $role): void
    {
        if ($this->isSuper()) {
            return;
        }

        abort_unless(array_diff($role->permissions->pluck('name')->all(), $this->heldPermissions()) === [], 403);
    }

    /**
     * Catalog grouped by area: 'orders' => ['view-orders', 'manage-orders'].
     * Split on the first '-' (action prefix + area); data-driven so new permissions appear automatically.
     *
     * @return array<string,array<int,string>>
     */
    protected function permissionGroups(): array
    {
        $groups = [];
        foreach ($this->assignablePermissions() as $name) {
            $area = str_contains($name, '-') ? explode('-', $name, 2)[1] : $name;
            $groups[$area][] = $name;
        }
        ksort($groups);

        return $groups;
    }

    protected function guardRole(Role $role): void
    {
        abort_if($role->name === User::SUPER_ADMIN_ROLE && ! $this->isSuper(), 403);
        $this->guardRoleSubset($role);
    }

    public function create(): void
    {
        $this->authorizeManage('manage-roles');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage('manage-roles');
        $role = Role::where('guard_name', 'web')->findOrFail($id);
        $this->guardRole($role);

        $this->resetForm();
        $this->editingId = $role->id;
        $this->form_name = $role->name;
        $restricted = $this->restrictedFor($role);
        $this->preservedPermissions = $restricted;
        $this->selectedPermissions = array_values(array_diff($role->permissions->pluck('name')->all(), $restricted));
        // super_admin is view-only for everyone; system roles cannot be renamed.
        $this->readOnly = $role->name === User::SUPER_ADMIN_ROLE;
        $this->nameLocked = in_array($role->name, self::UNDELETABLE, true);
        $this->showForm = true;
    }

    public function store(): void
    {
        $this->authorizeManage('manage-roles');

        $role = null;
        if ($this->editingId) {
            $role = Role::where('guard_name', 'web')->findOrFail($this->editingId);
            $this->guardRole($role);
            abort_if($role->name === User::SUPER_ADMIN_ROLE, 403);
            // System roles (super_admin / staff) can never be renamed.
            abort_if(in_array($role->name, self::UNDELETABLE, true) && $this->form_name !== $role->name, 403);
        }

        foreach ($this->selectedPermissions as $p) {
            if (! is_string($p) && ! is_int($p)) {
                abort(422);
            }
        }
        $this->selectedPermissions = array_values(array_unique(array_map('strval', $this->selectedPermissions)));
        $assignable = $this->assignablePermissions();
        // Permissions the actor cannot grant stay exactly as they are on the role.
        $preserved = $role ? $this->restrictedFor($role) : [];

        $v = $this->validate([
            'form_name' => ['required', 'string', 'max:125',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->editingId)],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        // Escalation guard: the client may not ADD anything outside what this actor may grant.
        abort_unless(array_diff($this->selectedPermissions, $assignable) === [], 403);

        $final = array_values(array_unique(array_merge(
            array_intersect($this->selectedPermissions, $assignable),
            $preserved
        )));

        DB::transaction(function () use ($role, $v, $final) {
            if ($role) {
                $role->update(['name' => $v['form_name']]);
                session()->flash('updated_msg', __('admin.roles.updated_msg'));
            } else {
                $role = Role::create(['name' => $v['form_name'], 'guard_name' => 'web']);
                session()->flash('created_msg', __('admin.roles.created_msg'));
            }
            $role->syncPermissions($final);
        });

        $this->resetForm();
    }

    /** Alias so a form can post either name. */
    public function update(): void
    {
        $this->store();
    }

    public function delete(int $id): void
    {
        $this->authorizeManage('manage-roles');
        $role = Role::where('guard_name', 'web')->findOrFail($id);
        $this->guardRole($role);
        abort_if(in_array($role->name, self::UNDELETABLE, true), 403);

        $deleted = DB::transaction(function () use ($role) {
            // Lock the role row so a user can't be attached between the check and the delete.
            $locked = Role::where('guard_name', 'web')->lockForUpdate()->find($role->id);
            if (! $locked || $locked->users()->count() > 0) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            session()->flash('error_msg', __('admin.roles.has_users'));

            return;
        }

        if ($this->editingId === $role->id) {
            $this->resetForm();
        }
        session()->flash('deleted_msg', __('admin.roles.deleted_msg'));
    }

    public function cancelForm(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'readOnly', 'nameLocked', 'preservedPermissions', 'form_name', 'selectedPermissions']);
        $this->resetValidation();
    }

    public function render()
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get();

        return view('livewire.admin.roles', [
            'roles' => $roles,
            'permissionGroups' => $this->permissionGroups(),
            'isSuper' => $this->isSuper(),
            'undeletable' => self::UNDELETABLE,
        ])->title(__('admin.roles.title'));
    }
}
