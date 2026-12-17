<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Users extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-users';
    use WithPagination;

    public string $search = '';
    public string $role = '';
    public string $status = '';

    /**
     * Toggle a boolean role flag; never on your own account.
     *
     * Moderation split (by TARGET): is_admin toggles and ANY flag on a staff (is_admin) account need
     * `manage-staff`; buyer/seller flags on a pure customer need `manage-users`.
     */
    public function toggleFlag(int $id, string $flag): void
    {
        if (! in_array($flag, ['is_buyer', 'is_seller', 'is_admin'], true)) {
            abort_unless(Auth::user()?->can('manage-staff') || Auth::user()?->can('manage-users'), 403);

            return;
        }

        DB::transaction(function () use ($id, $flag) {
            // Row lock on the target so the guard below and the write see the same state.
            $user = User::query()->lockForUpdate()->findOrFail($id);
            $this->authorizeManage($flag === 'is_admin' || $user->is_admin ? 'manage-staff' : 'manage-users');
            abort_if($user->id === Auth::id(), 403);
            $this->guardTarget($user);

            $demoting = $flag === 'is_admin' && (bool) $user->is_admin;
            if ($demoting) {
                $this->abortIfLastSuperAdmin($user);
            }

            $user->forceFill([$flag => ! $user->{$flag}])->save();

            if ($demoting) {
                $user->syncRoles([]);
            }
        });
    }

    /** Block/unblock. Staff (is_admin) targets need `manage-staff`; customers need `manage-users`. */
    public function toggleStatus(int $id): void
    {
        DB::transaction(function () use ($id) {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            $this->authorizeManage($user->is_admin ? 'manage-staff' : 'manage-users');
            abort_if($user->id === Auth::id(), 403);
            $this->guardTarget($user);

            $blocking = $user->status === 'active';
            if ($blocking) {
                $this->abortIfLastSuperAdmin($user);
            }

            $attrs = ['status' => $blocking ? 'blocked' : 'active'];
            if ($blocking) {
                // End live sessions immediately: rotate the remember token and drop DB sessions.
                $attrs['remember_token'] = Str::random(60);
            }
            $user->forceFill($attrs)->save();

            if ($blocking && config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });
    }

    // ---- Staff management (create / edit / reset password / roles) ----

    public bool $showForm = false;
    #[Locked]
    public ?int $editingId = null;
    public string $form_name = '';
    public string $form_email = '';
    public ?string $form_phone = '';
    public string $form_password = '';
    public string $form_password_confirmation = '';
    /** @var array<int,string> */
    public array $selectedRoles = [];

    #[Locked]
    public ?int $resettingId = null;
    public string $reset_password = '';
    public string $reset_password_confirmation = '';

    protected function actorIsSuper(): bool
    {
        return (bool) Auth::user()?->hasRole(User::SUPER_ADMIN_ROLE);
    }

    /** @return array<int,string> permission names the user holds (direct + via roles). */
    protected function permissionNames(User $user): array
    {
        return $user->getAllPermissions()->where('guard_name', 'web')->pluck('name')->all();
    }

    /**
     * Role names the current actor may assign. Subset rule: a non-super actor may only assign a role
     * whose every permission they hold themselves (which inherently excludes super_admin and any role
     * carrying manage-staff/manage-roles the actor lacks). super_admin may assign any role.
     */
    protected function assignableRoles(): array
    {
        $roles = Role::query()->where('guard_name', 'web')->with('permissions')->orderBy('name')->get();

        if ($this->actorIsSuper()) {
            return $roles->pluck('name')->all();
        }

        $mine = $this->permissionNames(Auth::user());

        return $roles
            ->reject(fn (Role $r) => $r->name === User::SUPER_ADMIN_ROLE)
            ->filter(fn (Role $r) => array_diff($r->permissions->pluck('name')->all(), $mine) === [])
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * Target guard: a non-super actor may only act on a target whose privileges are a subset of their own
     * (never a super_admin). Prevents lateral takeover of a more-privileged admin.
     */
    protected function guardTarget(User $target): void
    {
        if ($this->actorIsSuper()) {
            return;
        }

        abort_if($target->hasRole(User::SUPER_ADMIN_ROLE), 403);
        abort_unless(
            array_diff($this->permissionNames($target), $this->permissionNames(Auth::user())) === [],
            403
        );
    }

    /** This screen only ever manages admin/staff accounts, never customers, and never the actor's own account. */
    protected function guardManagedTarget(User $target): void
    {
        abort_unless($target->is_admin, 403);
        abort_if((int) $target->id === (int) Auth::id(), 403);
        $this->guardTarget($target);
    }

    /**
     * Never let a change leave zero active admin super_admins. Call inside a DB::transaction: the other
     * super_admin rows are read with FOR UPDATE so two concurrent demotions serialize and can't both pass.
     */
    protected function abortIfLastSuperAdmin(User $target): void
    {
        if (! $target->hasRole(User::SUPER_ADMIN_ROLE) || ! $target->is_admin || $target->status !== 'active') {
            return;
        }

        $others = User::role(User::SUPER_ADMIN_ROLE)
            ->where('is_admin', true)
            ->where('status', 'active')
            ->where('users.id', '!=', $target->id)
            ->lockForUpdate()
            ->get(['users.id'])
            ->count();

        abort_if($others === 0, 403);
    }

    /** Reject non-flat / non-scalar client input cleanly (4xx) instead of a 500 on string conversion. */
    protected function normalizeSelectedRoles(): void
    {
        if (! is_array($this->selectedRoles)) {
            abort(422);
        }
        foreach ($this->selectedRoles as $r) {
            if (! is_string($r) && ! is_int($r)) {
                abort(422);
            }
        }

        $this->selectedRoles = array_values(array_unique(array_map('strval', $this->selectedRoles)));
    }

    public function create(): void
    {
        $this->authorizeManage('manage-staff');
        $this->resetForms();
        $this->selectedRoles = [User::DEFAULT_STAFF_ROLE];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage('manage-staff');
        $target = User::findOrFail($id);
        $this->guardManagedTarget($target);

        $this->resetForms();
        $this->editingId = $target->id;
        $this->form_name = (string) $target->name;
        $this->form_email = (string) $target->email;
        $this->form_phone = $target->phone;
        $this->selectedRoles = $target->getRoleNames()->all();
        $this->showForm = true;
    }

    public function store(): void
    {
        $this->authorizeManage('manage-staff');

        $target = null;
        if ($this->editingId) {
            $target = User::findOrFail($this->editingId);
            $this->guardManagedTarget($target);
        }

        $this->normalizeSelectedRoles();
        $assignable = $this->assignableRoles();
        // Privilege-escalation guard: anything outside the assignable (subset) set is refused outright.
        abort_unless(array_diff($this->selectedRoles, $assignable) === [], 403);

        $identity = User::identityRules($this->editingId);
        $rules = [
            'form_name' => $identity['name'],
            'form_email' => $identity['email'],
            'form_phone' => $identity['phone'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
        if (! $target) {
            $rules['form_password'] = ['required', 'string', 'confirmed', Password::defaults()];
        }
        $v = $this->validate($rules);

        $roles = $this->selectedRoles === [] ? [User::DEFAULT_STAFF_ROLE] : $this->selectedRoles;
        abort_unless(array_diff($roles, $assignable) === [], 403);

        DB::transaction(function () use ($target, $v, $roles) {
            if ($target) {
                $target = User::query()->lockForUpdate()->findOrFail($target->id);
                if (! in_array(User::SUPER_ADMIN_ROLE, $roles, true)) {
                    $this->abortIfLastSuperAdmin($target);
                }
                $target->forceFill([
                    'name' => $v['form_name'],
                    'email' => $v['form_email'],
                    'phone' => $v['form_phone'] ?: null,
                ])->save();
                $target->syncRoles($roles);
                session()->flash('updated_msg', __('admin.users.updated_msg'));
            } else {
                $user = new User([
                    'name' => $v['form_name'],
                    'email' => $v['form_email'],
                    'phone' => $v['form_phone'] ?: null,
                    'password' => $v['form_password'], // hashed by the model cast
                ]);
                $user->forceFill(['is_admin' => true, 'status' => 'active'])->save();
                $user->syncRoles($roles);
                session()->flash('created_msg', __('admin.users.created_msg'));
            }
        });

        $this->resetForms();
    }

    /** Alias so a form can post either name. */
    public function update(): void
    {
        $this->store();
    }

    public function startResetPassword(int $id): void
    {
        $this->authorizeManage('manage-staff');
        $target = User::findOrFail($id);
        $this->guardManagedTarget($target);

        $this->resetForms();
        $this->resettingId = $target->id;
    }

    public function resetPassword(?int $id = null): void
    {
        $this->authorizeManage('manage-staff');
        $target = User::findOrFail($id ?? $this->resettingId);
        $this->guardManagedTarget($target);

        $v = $this->validate([
            'reset_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        // Rotate the remember token and kill live sessions so a stolen session/cookie dies with the old password.
        $target->forceFill([
            'password' => $v['reset_password'],
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $target->id)->delete();
        }

        session()->flash('password_reset_msg', __('admin.users.password_reset_msg'));
        $this->resetForms();
    }

    public function cancelForm(): void
    {
        $this->resetForms();
    }

    protected function resetForms(): void
    {
        $this->reset(['showForm', 'editingId', 'form_name', 'form_email', 'form_phone', 'form_password',
            'form_password_confirmation', 'selectedRoles', 'resettingId', 'reset_password',
            'reset_password_confirmation']);
        $this->resetValidation();
    }

    public function updated($name): void
    {
        if (in_array($name, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'role', 'status']);
        $this->resetPage();
    }

    public function render()
    {
        $term = '%'.addcslashes(trim($this->search), '%_\\').'%';

        $users = User::query()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)
            ))
            ->when(in_array($this->role, ['buyer', 'seller', 'admin'], true),
                fn ($q) => $q->where('is_'.$this->role, true))
            ->when(in_array($this->status, ['active', 'blocked'], true),
                fn ($q) => $q->where('status', $this->status))
            ->with('roles')
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.users', [
            'users' => $users,
            'actorIsSuper' => $this->actorIsSuper(),
            'assignableRoles' => $this->showForm ? $this->assignableRoles() : [],
        ])->title(__('admin.users.title'));
    }
}
