<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\AssetStatus;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Room;
use App\Models\Vendor;
use App\Services\AssetScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ScannerController extends Controller
{
    public function index()
    {
        return view('scanner');
    }

    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        abort_if($code === '', 422, 'Kode barcode wajib diisi.');

        $asset = Asset::with(['category', 'status', 'branch', 'department', 'room', 'employee'])
            ->where(fn ($q) => $q->where('asset_tag', $code)->orWhere('barcode', $code)->orWhere('serial_number', $code))
            ->first();

        if (! $asset) {
            return response()->json(['message' => 'Aset tidak ditemukan untuk kode: '.$code], 404);
        }

        abort_unless(app(AssetScopeService::class)->allows($asset), 403, 'Aset berada di luar lingkup akses Anda.');

        return response()->json([
            'asset' => [
                'id' => $asset->id,
                'tag' => $asset->asset_tag,
                'name' => $asset->name,
                'serial' => $asset->serial_number,
                'category' => $asset->category?->name,
                'status' => $asset->status?->name,
                'status_color' => $asset->status?->color,
                'branch' => $asset->branch?->name,
                'department' => $asset->department?->name,
                'room' => $asset->room?->name,
                'employee' => $asset->employee?->name,
                'book_value' => business_money($asset->bookValue()),
                'url' => route('assets.show', $asset),
            ],
        ]);
    }

    public function options(Request $request, string $type)
    {
        $term = trim((string) $request->query('q', ''));
        $query = match ($type) {
            'categories' => AssetCategory::query()->where('is_active', true),
            'branches' => Branch::query()->where('is_active', true),
            'buildings' => Building::query()->with('branch'),
            'departments' => Department::query()->where('is_active', true)->with('branch'),
            'employees' => Employee::query()->where('is_active', true)->with('department'),
            'rooms' => Room::query()->with(['branch', 'building']),
            'vendors' => Vendor::query(),
            'brands' => Brand::query(),
            'models' => AssetModel::query()->with('brand'),
            'statuses' => AssetStatus::query()->orderBy('sort_order'),
            'assets' => Asset::query()->with(['status', 'branch', 'employee']),
            default => abort(404),
        };

        $searchFields = match ($type) {
            'assets' => ['name', 'asset_tag', 'serial_number', 'barcode'],
            'employees' => ['name', 'employee_no', 'email', 'position'],
            'vendors' => ['name', 'contact_name', 'email'],
            'branches', 'departments', 'rooms', 'categories' => ['name', 'code'],
            'statuses' => ['name', 'key'],
            default => ['name'],
        };

        $query->when($term !== '', function ($q) use ($searchFields, $term) {
            $table = $q->getModel()->getTable();
            $q->where(function ($inner) use ($searchFields, $term, $table) {
                foreach ($searchFields as $field) {
                    if (Schema::hasColumn($table, $field)) {
                        $inner->orWhere($field, 'like', '%'.$term.'%');
                    }
                }
            });
        });

        // Contextual parent filters
        if ($request->filled('branch_id') && in_array($type, ['buildings', 'rooms', 'departments', 'employees', 'assets'], true)) {
            $query->where('branch_id', $request->integer('branch_id'));
        }
        if ($request->filled('brand_id') && $type === 'models') {
            $query->where('brand_id', $request->integer('brand_id'));
        }
        if ($type === 'assets') {
            if ($request->boolean('non_terminal')) {
                $query->whereHas('status', fn ($q) => $q->where('is_terminal', false));
            }
            if ($request->boolean('assigned_only')) {
                $query->whereNotNull('employee_id');
            }
            if ($request->boolean('unassigned_only')) {
                $query->whereNull('employee_id')->whereHas('status', fn ($q) => $q->where('is_terminal', false));
            }
        }

        $user = auth()->user();
        if ($type === 'assets') {
            app(AssetScopeService::class)->apply($query, $user);
        }
        if (! $user->hasRole('Super Admin')) {
            if ($type === 'branches' && $user->branch_id) {
                $query->whereKey($user->branch_id);
            }
            if ($type === 'departments' && $user->department_id) {
                $query->whereKey($user->department_id);
            }
            if ($type === 'rooms' && $user->room_id) {
                $query->whereKey($user->room_id);
            }
        }

        $rows = $query->limit(25)->get();

        $results = $rows->map(function ($row) use ($type) {
            $label = match ($type) {
                'assets' => $row->asset_tag.' · '.$row->name.($row->employee ? ' ('.$row->employee->name.')' : ''),
                'employees' => ($row->employee_no ? $row->employee_no.' · ' : '').$row->name.($row->department ? ' — '.$row->department->name : ''),
                'rooms' => implode(' · ', array_filter([$row->branch?->name, $row->building?->name, $row->name])),
                'buildings' => ($row->branch ? $row->branch->name.' · ' : '').$row->name,
                'models' => ($row->brand ? $row->brand->name.' · ' : '').$row->name,
                default => $row->name,
            };

            return ['id' => $row->id, 'text' => $label];
        })->values();

        return response()->json(['results' => $results]);
    }
}
