<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->with('roleRecord.permissions')
            ->latest()
            ->get(['id', 'name', 'email', 'email_verified_at', 'role', 'created_at', 'updated_at'])
            ->map(function (User $user) {
                $roleRecord = $user->roleRecord;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? 'member',
                    'role_label' => $roleRecord?->name ?? Str::headline(str_replace('-', ' ', $user->role ?? 'member')),
                    'role_description' => $roleRecord?->description,
                    'permissions' => $roleRecord?->permissions?->map(fn (Permission $permission) => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'slug' => $permission->slug,
                        'group_name' => $permission->group_name,
                    ])->values() ?? [],
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'created_at' => $user->created_at?->toIso8601String(),
                    'updated_at' => $user->updated_at?->toIso8601String(),
                ];
            });

        $roleCounts = $users
            ->groupBy(fn (array $user) => $user['role'] ?? 'member')
            ->map->count();

        $roles = Role::query()
            ->withCount('users')
            ->with(['permissions' => fn ($query) => $query->orderBy('group_name')->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'user_count' => $role->users_count,
                'permission_ids' => $role->permissions->pluck('id')->values(),
                'permissions' => $role->permissions->map(fn (Permission $permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'slug' => $permission->slug,
                    'group_name' => $permission->group_name,
                    'description' => $permission->description,
                ])->values(),
            ]);

        return Inertia::render('users/Users', [
            'users' => $users,
            'roles' => $roles,
            'stats' => [
                'totalUsers' => $users->count(),
                'verifiedUsers' => $users->whereNotNull('email_verified_at')->count(),
                'memberRoles' => (int) ($roleCounts['member'] ?? 0),
                'roleOptions' => $roles->count(),
            ],
        ]);
    }

    public function roles()
    {
        $roles = Role::query()
            ->withCount('users')
            ->with(['permissions' => fn ($query) => $query->orderBy('group_name')->orderBy('name')])
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'user_count' => $role->users_count,
                'permission_ids' => $role->permissions->pluck('id')->values(),
                'permissions' => $role->permissions->map(fn (Permission $permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'slug' => $permission->slug,
                    'group_name' => $permission->group_name,
                    'description' => $permission->description,
                ])->values(),
            ]);

        return Inertia::render('users/roles/Roles', [
            'roles' => $roles,
        ]);
    }

    public function editRole(Role $role)
    {
        $role->loadCount('users');
        $role->load(['permissions' => fn ($query) => $query->orderBy('group_name')->orderBy('name')]);

        $permissions = Permission::query()
            ->orderBy('group_name')
            ->orderBy('name')
            ->get()
            ->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'slug' => $permission->slug,
                'group_name' => $permission->group_name,
                'description' => $permission->description,
            ]);

        return Inertia::render('users/roles/Edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'user_count' => $role->users_count,
                'permission_ids' => $role->permissions->pluck('id')->values(),
                'permissions' => $role->permissions->map(fn (Permission $permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'slug' => $permission->slug,
                    'group_name' => $permission->group_name,
                    'description' => $permission->description,
                ])->values(),
            ],
            'permissions' => $permissions,
        ]);
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,slug'],
        ]);
        $this->ensureSuperAdminAssignmentAllowed($request, $validated['role'], $user);

        $user->forceFill([
            'role' => $validated['role'],
        ])->save();

        return response()->json([
            'message' => 'User role updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', 'exists:roles,slug'],
        ]);
        $this->ensureSuperAdminAssignmentAllowed($request, $validated['role'], $user);

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function destroyUser(Request $request, User $user)
    {
        $this->ensureSuperAdminAssignmentAllowed($request, $user->role, $user);

        if ($request->user()?->id === $user->id) {
            abort(422, 'You cannot delete your own account.');
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }

    public function experts()
    {
        return $this->roleMembersPage(
            'expert',
            'Experts',
            'Review expert profiles, edit account details, and remove inactive accounts.',
            'users/experts/Experts',
        );
    }

    public function administrators()
    {
        return $this->roleMembersPage(
            'administrator',
            'Administrators',
            'Manage administrator accounts, update details, and remove access when needed.',
            'users/administrators/Administrators',
        );
    }

    public function farmers()
    {
        return $this->roleMembersPage(
            'farmer',
            'Farmers',
            'Maintain farmer accounts, edit profile information, and delete stale records.',
            'users/farmers/Farmers',
        );
    }

    public function storeRole(Request $request)
    {
        $request->merge([
            'slug' => Str::slug((string) $request->input('slug')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);

        return response()->json([
            'message' => 'Role created successfully.',
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
            ],
        ], 201);
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if ($role->slug === 'super-admin' && ! $request->user()?->hasRole('super-admin')) {
            abort(403, 'Only a Super Admin can change the Super Admin role.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);

        return response()->json([
            'message' => 'Role updated successfully.',
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
            ],
        ]);
    }

    public function storePermission(Request $request)
    {
        $request->merge([
            'slug' => Str::slug((string) $request->input('slug')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:permissions,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'group_name' => ['nullable', 'string', 'max:255'],
        ]);

        $permission = Permission::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'description' => $validated['description'] ?? null,
            'group_name' => $validated['group_name'] ?? null,
        ]);

        return response()->json([
            'message' => 'Permission created successfully.',
            'permission' => [
                'id' => $permission->id,
                'name' => $permission->name,
                'slug' => $permission->slug,
                'description' => $permission->description,
                'group_name' => $permission->group_name,
            ],
        ], 201);
    }

    private function roleMembersPage(string $roleSlug, string $pageTitle, string $pageDescription, string $view)
    {
        $users = User::query()
            ->with('roleRecord')
            ->where('role', $roleSlug)
            ->latest()
            ->get(['id', 'name', 'email', 'email_verified_at', 'role', 'created_at', 'updated_at'])
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? 'member',
                    'role_label' => $user->roleRecord?->name ?? Str::headline(str_replace('-', ' ', $user->role ?? 'member')),
                    'role_description' => $user->roleRecord?->description,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'created_at' => $user->created_at?->toIso8601String(),
                    'updated_at' => $user->updated_at?->toIso8601String(),
                ];
            });

        $roles = Role::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'is_system'])
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
            ]);

        return Inertia::render($view, [
            'users' => $users,
            'roles' => $roles,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
            'roleSlug' => $roleSlug,
            'stats' => [
                'totalUsers' => $users->count(),
                'verifiedUsers' => $users->whereNotNull('email_verified_at')->count(),
                'roleOptions' => $roles->count(),
            ],
        ]);
    }

    private function ensureSuperAdminAssignmentAllowed(Request $request, ?string $roleSlug, User $targetUser): void
    {
        if (
            ($roleSlug === 'super-admin' || $targetUser->hasRole('super-admin')) &&
            ! $request->user()?->hasRole('super-admin')
        ) {
            abort(403, 'Only a Super Admin can assign or remove the Super Admin role.');
        }
    }
}
