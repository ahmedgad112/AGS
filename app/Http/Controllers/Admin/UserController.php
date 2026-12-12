<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');

        return Inertia::render('admin/users/Index', [
            'filters' => ['search' => $search],
            'users' => User::query()
                ->with('roles:id,name')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (User $user): array => [...$this->present($user), 'can_edit' => $request->user()->covers($user),
                    'can_impersonate' => $request->user()->canImpersonate($user)]),
        ]);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->create($request->payload());

        return $this->saved('users.created');
    }

    public function edit(User $user): Response
    {
        Gate::authorize('manage', $user);

        return $this->form($user);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->payload());

        return $this->saved('users.updated');
    }

    private function form(?User $user = null): Response
    {
        return Inertia::render('admin/users/Form', [
            'user' => $user ? [
                ...$this->present($user->load('roles:id,name')),
                'permissions' => $user->getDirectPermissions()->pluck('name'),
            ] : null,
            'roles' => Role::orderBy('id')->pluck('name'),
            'permissions' => Permission::values(),
            'rolePermissions' => Role::with('permissions:id,name')->get()->mapWithKeys(fn (Role $role): array => [
                $role->name => $role->name === 'Super Admin' ? Permission::values() : $role->permissions->pluck('name'),
            ]),
            'requires' => collect(Permission::cases())->mapWithKeys(fn (Permission $permission): array => [$permission->value => $permission->requires()]),
        ]);
    }

    /** @return array<string, mixed> */
    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('name')->all(),
        ];
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.{$message}")]);

        return to_route('admin.users.index');
    }
}
