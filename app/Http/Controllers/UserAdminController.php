<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserAdminController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('users.view'), 403);

        return view('access.users', [
            'users' => User::with(['roles', 'branch', 'department', 'room', 'employee', 'assetCategoryScopes'])->latest()->get(),
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'rooms' => Room::with('branch')->orderBy('name')->get(),
            'categories' => AssetCategory::orderBy('name')->get(),
            'employees' => Employee::whereNull('user_id')->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('users.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['exists:asset_categories,id'],
        ]);

        $plainPassword = ! empty($data['password']) ? $data['password'] : Str::password(12);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($plainPassword),
            'branch_id' => $data['branch_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'room_id' => $data['room_id'] ?? null,
        ]);

        $user->syncRoles([(int) $data['role_id']]);
        $user->assetCategoryScopes()->sync($data['category_ids'] ?? []);

        if (! empty($data['employee_id'])) {
            Employee::whereKey($data['employee_id'])->update(['user_id' => $user->id]);
        }

        $msg = ! empty($data['password'])
            ? 'Akun pengguna berhasil dibuat.'
            : 'Akun dibuat dengan kata sandi sementara: '.$plainPassword.' (segera simpan atau minta reset password).';

        return back()->with('success', $msg);
    }

    public function updateScope(Request $request, User $user)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('users.edit'), 403);
        abort_if($user->id === auth()->id(), 422, 'Akun Anda sendiri tidak dapat diubah dari halaman ini.');

        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['exists:asset_categories,id'],
        ]);

        $user->update([
            'branch_id' => $data['branch_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'room_id' => $data['room_id'] ?? null,
        ]);
        $user->syncRoles([(int) $data['role_id']]);
        $user->assetCategoryScopes()->sync($data['category_ids'] ?? []);

        return back()->with('success', 'Role dan data scope pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('users.delete'), 403);
        abort_if($user->id === auth()->id(), 422, 'Anda tidak dapat menghapus akun sendiri.');
        Employee::where('user_id', $user->id)->update(['user_id' => null]);
        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
