<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\Users\UserManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $userManagementService) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->latest()
            ->paginate(20);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        /** @var User $actor */
        $actor = $request->user();

        return view('admin.users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => $this->assignableRolesFor($actor),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var array{name: string, email: string, password: string, role: string, is_active?: bool} $validated */
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $this->userManagementService->createUser($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('User created successfully.'));
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        $user->load('roles');

        /** @var User $actor */
        $actor = $request->user();

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->assignableRolesFor($actor),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, email: string, password?: ?string, role: string} $validated */
        $validated = $request->validated();

        $this->userManagementService->updateUser($actor, $user, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? null,
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('User updated successfully.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->deleteUser($actor, $user);

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('User deleted successfully.'));
    }

    /**
     * @return Collection<int, Role>
     */
    private function assignableRolesFor(User $actor): Collection
    {
        $query = Role::query()->orderBy('name');

        if (! $actor->hasRole('Super Admin')) {
            $query->where('name', 'Editor');
        }

        return $query->get();
    }
}
