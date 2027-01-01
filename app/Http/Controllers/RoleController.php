<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('roles.view'), 403);

        $permissions = Permission::orderBy('name')->get();
        $groupedPermissions = $permissions->groupBy(fn (Permission $perm) => explode('.', $perm->name)[0] ?? 'other');

        return view('access.roles', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(),
            'permissions' => $permissions,
            'groupedPermissions' => $groupedPermissions,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('roles.create'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', 'Role "'.$role->name.'" berhasil dibuat.');
    }

    public function update(Request $request, Role $role)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('roles.edit'), 403);
        abort_if($role->name === 'Super Admin', 422, 'Role Super Admin dilindungi sistem.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name,'.$role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', 'Hak akses role "'.$role->name.'" berhasil diperbarui.');
    }

    public function destroy(Role $role)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('roles.delete'), 403);
        abort_if($role->name === 'Super Admin', 422, 'Role Super Admin tidak dapat dihapus.');
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Role masih digunakan oleh pengguna aktif. Pindahkan role pengguna terlebih dahulu.']);
        }
        $role->delete();

        return back()->with('success', 'Role berhasil dihapus.');
    }
}
