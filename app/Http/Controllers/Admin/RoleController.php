<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/roles/Index', [
            'roles' => Role::with('permissions:id,name')->withCount('users')->orderBy('id')->get()
                ->map(fn (Role $role): array => [
                    ...$this->present($role),
                    'users_count' => $role->getAttribute('users_count'),
                    'is_default' => $role->isDefault(),
                    'is_locked' => $role->name === RoleName::SuperAdmin->value,
                    'can_manage' => $request->user()->holdsAll($role->permissions->pluck('name')->all()),
                ]),
        ]);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->roles->save(new Role(['guard_name' => 'web']), $request->payload());

        return $this->done('roles.created');
    }

    public function edit(Role $role): Response
    {
        $this->ensureEditable($role);

        return $this->form($role);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->save($role, $request->payload());

        return $this->done('roles.updated');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->isDefault(), 403);
        $this->ensureEditable($role);

        if ($role->users()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.roles.in_use')]);

            return back();
        }

        $role->delete();

        return $this->done('roles.deleted');
    }

    private function ensureEditable(Role $role): void
    {
        abort_if($role->name === RoleName::SuperAdmin->value, 403);
        abort_unless(request()->user()->holdsAll($role->permissions->pluck('name')->all()), 403);
    }

    private function form(?Role $role = null): Response
    {
        return Inertia::render('admin/roles/Form', [
            'role' => $role ? [...$this->present($role), 'is_default' => $role->isDefault()] : null,
            'permissions' => Permission::values(),
        ]);
    }

    /** @return array<string, mixed> */
    private function present(Role $role): array
    {
        return ['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.{$message}")]);

        return to_route('admin.roles.index');
    }
}
