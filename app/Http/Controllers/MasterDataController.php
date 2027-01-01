<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Room;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MasterDataController extends Controller
{
    private function authorizeMaster(string $action): void
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('masters.'.$action), 403);
    }

    public function index()
    {
        $this->authorizeMaster('view');

        return view('masters.index', [
            'branches' => Branch::withCount(['assets', 'buildings', 'rooms'])->orderBy('name')->get(),
            'buildings' => Building::with('branch')->withCount('rooms')->orderBy('name')->get(),
            'rooms' => Room::with(['branch', 'building'])->withCount('assets')->orderBy('name')->get(),
            'departments' => Department::with('branch')->withCount('assets')->orderBy('name')->get(),
            'employees' => Employee::with(['branch', 'department', 'user'])->withCount('assets')->orderBy('name')->get(),
            'categories' => AssetCategory::withCount('assets')->with('fields')->orderBy('name')->get(),
            'vendors' => Vendor::withCount('assets')->orderBy('name')->get(),
            'brands' => Brand::withCount(['models', 'assets'])->orderBy('name')->get(),
            'models' => AssetModel::with('brand')->orderBy('name')->get(),
            'availableUsers' => User::doesntHave('employee')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeMaster('create');
        $type = $request->validate([
            'type' => ['required', 'in:branch,department,building,room,employee,category,vendor,brand,model'],
        ])['type'];

        switch ($type) {
            case 'branch':
                $data = $request->validate([
                    'code' => ['required', 'string', 'max:32', 'unique:branches,code'],
                    'name' => ['required', 'string', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'pic_name' => ['nullable', 'string', 'max:120'],
                    'phone' => ['nullable', 'string', 'max:80'],
                ]);
                Branch::create($data + ['is_active' => true]);
                break;

            case 'building':
                $data = $request->validate([
                    'branch_id' => ['required', 'exists:branches,id'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                Building::create($data);
                break;

            case 'room':
                $data = $request->validate([
                    'branch_id' => ['required', 'exists:branches,id'],
                    'building_id' => ['nullable', 'exists:buildings,id'],
                    'code' => ['nullable', 'string', 'max:32'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                Room::create($data);
                break;

            case 'department':
                $data = $request->validate([
                    'branch_id' => ['nullable', 'exists:branches,id'],
                    'code' => ['nullable', 'string', 'max:32'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                Department::create($data + ['is_active' => true]);
                break;

            case 'employee':
                $data = $request->validate([
                    'branch_id' => ['nullable', 'exists:branches,id'],
                    'department_id' => ['nullable', 'exists:departments,id'],
                    'user_id' => ['nullable', 'exists:users,id'],
                    'employee_no' => ['nullable', 'string', 'max:80', 'unique:employees,employee_no'],
                    'name' => ['required', 'string', 'max:150'],
                    'position' => ['nullable', 'string', 'max:120'],
                    'email' => ['nullable', 'email', 'max:190'],
                    'phone' => ['nullable', 'string', 'max:80'],
                    'create_portal_login' => ['nullable', 'boolean'],
                    'portal_password' => ['nullable', 'string', 'min:8'],
                ]);

                $userId = $data['user_id'] ?? null;
                if ($request->boolean('create_portal_login') && ! $userId) {
                    if (empty($data['email'])) {
                        return back()->withErrors(['email' => 'Email wajib diisi jika ingin membuat akun Employee Self-Service.'])->withInput();
                    }
                    $request->validate(['email' => ['unique:users,email']]);
                    $portalUser = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => Hash::make($data['portal_password'] ?: 'Karyawan123!'),
                        'branch_id' => $data['branch_id'] ?? null,
                        'department_id' => $data['department_id'] ?? null,
                    ]);
                    if (\Spatie\Permission\Models\Role::where('name', 'Karyawan')->exists()) {
                        $portalUser->assignRole('Karyawan');
                    }
                    $userId = $portalUser->id;
                }

                Employee::create([
                    'branch_id' => $data['branch_id'] ?? null,
                    'department_id' => $data['department_id'] ?? null,
                    'user_id' => $userId,
                    'employee_no' => $data['employee_no'] ?? null,
                    'name' => $data['name'],
                    'position' => $data['position'] ?? null,
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'is_active' => true,
                ]);
                break;

            case 'category':
                $data = $request->validate([
                    'code' => ['required', 'string', 'max:32', 'unique:asset_categories,code'],
                    'name' => ['required', 'string', 'max:120'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'depreciation_method' => ['required', 'in:none,straight_line,declining_balance'],
                    'useful_life_months' => ['required', 'integer', 'min:1', 'max:1200'],
                    'salvage_value' => ['nullable', 'numeric', 'min:0'],
                ]);
                AssetCategory::create($data + [
                    'salvage_value' => $data['salvage_value'] ?? 0,
                    'use_global_depreciation' => $request->boolean('use_global_depreciation'),
                    'is_active' => true,
                ]);
                break;

            case 'vendor':
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:150'],
                    'contact_name' => ['nullable', 'string', 'max:120'],
                    'email' => ['nullable', 'email', 'max:190'],
                    'phone' => ['nullable', 'string', 'max:80'],
                    'address' => ['nullable', 'string', 'max:500'],
                ]);
                Vendor::create($data);
                break;

            case 'brand':
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:120', 'unique:brands,name'],
                ]);
                Brand::create($data);
                break;

            case 'model':
                $data = $request->validate([
                    'brand_id' => ['nullable', 'exists:brands,id'],
                    'name' => ['required', 'string', 'max:150'],
                ]);
                AssetModel::create($data);
                break;
        }

        return back()->with('success', 'Master data berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $this->authorizeMaster('edit');

        switch ($type) {
            case 'branch':
                $branch = Branch::findOrFail($id);
                $data = $request->validate([
                    'code' => ['required', 'string', 'max:32', 'unique:branches,code,'.$branch->id],
                    'name' => ['required', 'string', 'max:150'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'pic_name' => ['nullable', 'string', 'max:120'],
                    'phone' => ['nullable', 'string', 'max:80'],
                ]);
                $branch->update($data);
                break;

            case 'building':
                $building = Building::findOrFail($id);
                $data = $request->validate([
                    'branch_id' => ['required', 'exists:branches,id'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                $building->update($data);
                break;

            case 'room':
                $room = Room::findOrFail($id);
                $data = $request->validate([
                    'branch_id' => ['required', 'exists:branches,id'],
                    'building_id' => ['nullable', 'exists:buildings,id'],
                    'code' => ['nullable', 'string', 'max:32'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                $room->update($data);
                break;

            case 'department':
                $department = Department::findOrFail($id);
                $data = $request->validate([
                    'branch_id' => ['nullable', 'exists:branches,id'],
                    'code' => ['nullable', 'string', 'max:32'],
                    'name' => ['required', 'string', 'max:120'],
                ]);
                $department->update($data);
                break;

            case 'employee':
                $employee = Employee::findOrFail($id);
                $data = $request->validate([
                    'branch_id' => ['nullable', 'exists:branches,id'],
                    'department_id' => ['nullable', 'exists:departments,id'],
                    'user_id' => ['nullable', 'exists:users,id'],
                    'employee_no' => ['nullable', 'string', 'max:80', 'unique:employees,employee_no,'.$employee->id],
                    'name' => ['required', 'string', 'max:150'],
                    'position' => ['nullable', 'string', 'max:120'],
                    'email' => ['nullable', 'email', 'max:190'],
                    'phone' => ['nullable', 'string', 'max:80'],
                ]);
                $employee->update($data);
                break;

            case 'category':
                $category = AssetCategory::findOrFail($id);
                $data = $request->validate([
                    'code' => ['required', 'string', 'max:32', 'unique:asset_categories,code,'.$category->id],
                    'name' => ['required', 'string', 'max:120'],
                    'description' => ['nullable', 'string', 'max:500'],
                    'depreciation_method' => ['required', 'in:none,straight_line,declining_balance'],
                    'useful_life_months' => ['required', 'integer', 'min:1', 'max:1200'],
                    'salvage_value' => ['nullable', 'numeric', 'min:0'],
                ]);
                $category->update($data + [
                    'salvage_value' => $data['salvage_value'] ?? 0,
                    'use_global_depreciation' => $request->boolean('use_global_depreciation'),
                ]);
                break;

            case 'vendor':
                $vendor = Vendor::findOrFail($id);
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:150'],
                    'contact_name' => ['nullable', 'string', 'max:120'],
                    'email' => ['nullable', 'email', 'max:190'],
                    'phone' => ['nullable', 'string', 'max:80'],
                    'address' => ['nullable', 'string', 'max:500'],
                ]);
                $vendor->update($data);
                break;

            case 'brand':
                $brand = Brand::findOrFail($id);
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:120', 'unique:brands,name,'.$brand->id],
                ]);
                $brand->update($data);
                break;

            case 'model':
                $model = AssetModel::findOrFail($id);
                $data = $request->validate([
                    'brand_id' => ['nullable', 'exists:brands,id'],
                    'name' => ['required', 'string', 'max:150'],
                ]);
                $model->update($data);
                break;

            default:
                abort(404);
        }

        return back()->with('success', 'Master data berhasil diperbarui.');
    }

    public function destroy(string $type, int $id)
    {
        $this->authorizeMaster('delete');

        switch ($type) {
            case 'branch':
                $row = Branch::findOrFail($id);
                if ($row->assets()->exists()) {
                    return back()->withErrors(['delete' => 'Cabang masih memiliki aset terdaftar.']);
                }
                $row->delete();
                break;
            case 'building':
                Building::findOrFail($id)->delete();
                break;
            case 'room':
                Room::findOrFail($id)->delete();
                break;
            case 'department':
                Department::findOrFail($id)->delete();
                break;
            case 'employee':
                $row = Employee::findOrFail($id);
                if ($row->assets()->exists()) {
                    return back()->withErrors(['delete' => 'Karyawan masih memegang aset aktif. Lakukan Check-In terlebih dahulu.']);
                }
                $row->delete();
                break;
            case 'category':
                $row = AssetCategory::findOrFail($id);
                if ($row->assets()->exists()) {
                    return back()->withErrors(['delete' => 'Kategori masih digunakan oleh aset.']);
                }
                $row->delete();
                break;
            case 'vendor':
                Vendor::findOrFail($id)->delete();
                break;
            case 'brand':
                Brand::findOrFail($id)->delete();
                break;
            case 'model':
                AssetModel::findOrFail($id)->delete();
                break;
            default:
                abort(404);
        }

        return back()->with('success', 'Data referensi berhasil dihapus.');
    }
}
