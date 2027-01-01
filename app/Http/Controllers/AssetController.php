<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAttachment;
use App\Models\AssetCategory;
use App\Models\AssetEvent;
use App\Models\AssetModel;
use App\Models\AssetStatus;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Room;
use App\Models\Vendor;
use App\Services\AssetScopeService;
use App\Services\AssetTagService;
use App\Services\DepreciationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class AssetController extends Controller
{
    private function scopedQuery()
    {
        $query = Asset::query()->with(['category', 'status', 'branch', 'department', 'room', 'employee']);

        return app(AssetScopeService::class)->apply($query);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.view'), 403);

        if ($request->ajax()) {
            $query = $this->scopedQuery();
            foreach (['category_id', 'branch_id', 'department_id', 'status_id'] as $field) {
                if ($request->filled($field)) {
                    $query->where($field, $request->integer($field));
                }
            }

            return DataTables::eloquent($query)
                ->addColumn('select', fn (Asset $asset) => '<input class="form-check-input row-select" type="checkbox" value="'.$asset->id.'" aria-label="Pilih aset">')
                ->editColumn('asset_tag', fn (Asset $asset) => '<a href="'.route('assets.show', $asset).'" class="fw-semibold text-reset">'.e($asset->asset_tag).'</a>')
                ->addColumn('category_name', fn (Asset $asset) => $asset->category?->name ?? '—')
                ->addColumn('status_badge', fn (Asset $asset) => '<span class="badge bg-'.e($asset->status?->color ?? 'secondary').'-lt">'.e($asset->status?->name ?? 'Unknown').'</span>')
                ->addColumn('location', fn (Asset $asset) => implode(' · ', array_filter([$asset->branch?->name, $asset->room?->name])) ?: '—')
                ->addColumn('holder', fn (Asset $asset) => $asset->employee?->name ?? '—')
                ->addColumn('purchase_cost_formatted', fn (Asset $asset) => business_money($asset->purchase_cost))
                ->addColumn('book_value', fn (Asset $asset) => business_money($asset->bookValue()))
                ->addColumn('warranty_formatted', function (Asset $asset) {
                    if (! $asset->warranty_until) {
                        return '<span class="text-secondary">—</span>';
                    }
                    $ws = $asset->warrantyStatus();

                    return '<span class="badge bg-'.e($ws['color']).'-lt">'.e(format_app_date($asset->warranty_until)).'</span>';
                })
                ->addColumn('actions', function (Asset $asset) {
                    $btns = '<div class="btn-list flex-nowrap">';
                    $btns .= '<a class="btn btn-sm btn-ghost-primary" title="Detail 360°" href="'.route('assets.show', $asset).'"><i class="ti ti-eye"></i></a>';
                    if (auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.edit')) {
                        $btns .= '<a class="btn btn-sm btn-ghost-secondary" title="Edit" href="'.route('assets.edit', $asset).'"><i class="ti ti-pencil"></i></a>';
                    }
                    $btns .= '</div>';

                    return $btns;
                })
                ->rawColumns(['select', 'asset_tag', 'status_badge', 'warranty_formatted', 'actions'])
                ->toJson();
        }

        return view('assets.index', [
            'categories' => AssetCategory::where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::with('branch')->orderBy('name')->get(),
            'statuses' => AssetStatus::orderBy('sort_order')->get(),
        ]);
    }

    public function create()
    {
        $this->authorizeAction('create');

        return view('assets.form', ['asset' => new Asset(), ...$this->formData()]);
    }

    public function store(Request $request, AssetTagService $tags)
    {
        $this->authorizeAction('create');
        $data = app(AssetScopeService::class)->constrainInput($this->validateAsset($request), true);
        $data['created_by'] = auth()->id();

        $category = AssetCategory::with('fields')->findOrFail($data['category_id']);
        $branch = Branch::find($data['branch_id'] ?? null);
        $data['asset_tag'] = ! empty($data['asset_tag']) ? $data['asset_tag'] : $tags->next($branch, $category);
        $data['barcode'] = ! empty($data['barcode']) ? $data['barcode'] : $data['asset_tag'];

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('assets', 'public');
        }
        $data['specifications'] = $this->customValues($request, $category);

        $asset = Asset::create($data);
        $this->storeAttachments($request, $asset);
        $this->event($asset, 'registered', 'Aset didaftarkan dengan kode '.$asset->asset_tag);

        return redirect()->route('assets.show', $asset)->with('success', 'Aset berhasil didaftarkan.');
    }

    public function show(Asset $asset, DepreciationService $depreciation)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.view'), 403);

        $asset = $this->scopedQuery()
            ->with([
                'category.fields', 'status', 'branch', 'department', 'room.building',
                'employee', 'vendor', 'brand', 'assetModel',
                'events.user', 'attachments', 'maintenanceTickets.vendor',
                'handovers.employee', 'disposals',
            ])
            ->findOrFail($asset->id);

        return view('assets.show', [
            'asset' => $asset,
            'depreciationRule' => $depreciation->resolveRule($asset),
            'depreciationSchedule' => $depreciation->schedule($asset),
            'bookValue' => $depreciation->bookValue($asset),
            'accumulatedDep' => $depreciation->accumulatedDepreciation($asset),
            'maintenanceTotal' => $asset->totalMaintenanceCost(),
            'tco' => $asset->totalCostOfOwnership(),
            'warrantyStatus' => $asset->warrantyStatus(),
        ]);
    }

    public function edit(Asset $asset)
    {
        $this->authorizeAction('edit');
        $asset = $this->scopedQuery()->with(['branch', 'department', 'room', 'employee', 'vendor', 'brand', 'assetModel'])->findOrFail($asset->id);

        return view('assets.form', ['asset' => $asset, ...$this->formData()]);
    }

    public function update(Request $request, Asset $asset)
    {
        $this->authorizeAction('edit');
        $asset = $this->scopedQuery()->findOrFail($asset->id);
        $data = app(AssetScopeService::class)->constrainInput($this->validateAsset($request, $asset));
        $category = AssetCategory::with('fields')->findOrFail($data['category_id']);

        if ($request->hasFile('photo')) {
            if ($asset->photo_path) {
                Storage::disk('public')->delete($asset->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('assets', 'public');
        }
        $data['specifications'] = $this->customValues($request, $category, $asset);
        $asset->update($data);
        $this->storeAttachments($request, $asset);
        $this->event($asset, 'updated', 'Data aset diperbarui');

        return redirect()->route('assets.show', $asset)->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset)
    {
        $this->authorizeAction('delete');
        $asset = $this->scopedQuery()->findOrFail($asset->id);
        $this->event($asset, 'archived', 'Aset diarsipkan');
        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Aset berhasil diarsipkan.');
    }

    public function bulkAction(Request $request)
    {
        $this->authorizeAction('edit');
        $data = $request->validate([
            'action' => ['required', 'in:move,status'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'exists:assets,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'status_id' => ['nullable', 'exists:asset_statuses,id'],
        ]);

        $assets = app(AssetScopeService::class)->apply(Asset::whereIn('id', $data['asset_ids']))->get();
        abort_if($assets->count() !== count($data['asset_ids']), 403, 'Sebagian aset berada di luar scope akses Anda.');

        if ($data['action'] === 'status') {
            $request->validate(['status_id' => ['required', 'exists:asset_statuses,id']]);
            $status = AssetStatus::findOrFail($data['status_id']);
            DB::transaction(function () use ($assets, $status) {
                foreach ($assets as $asset) {
                    $asset->update(['status_id' => $status->id]);
                    $this->event($asset, 'bulk_status', 'Status diubah massal menjadi '.$status->name);
                }
            });

            return back()->with('success', $assets->count().' aset berhasil diubah statusnya menjadi '.$status->name.'.');
        }

        $branch = ! empty($data['branch_id']) ? Branch::find($data['branch_id']) : null;
        $room = ! empty($data['room_id']) ? Room::find($data['room_id']) : null;
        $department = ! empty($data['department_id']) ? Department::find($data['department_id']) : null;

        DB::transaction(function () use ($assets, $data, $branch, $room, $department) {
            foreach ($assets as $asset) {
                $updates = [];
                if (array_key_exists('branch_id', $data) && $data['branch_id']) {
                    $updates['branch_id'] = $data['branch_id'];
                }
                if (array_key_exists('department_id', $data) && $data['department_id']) {
                    $updates['department_id'] = $data['department_id'];
                }
                if (array_key_exists('room_id', $data) && $data['room_id']) {
                    $updates['room_id'] = $data['room_id'];
                }
                if ($updates) {
                    $asset->update($updates);
                    $dest = implode(' · ', array_filter([$branch?->name, $department?->name, $room?->name]));
                    $this->event($asset, 'bulk_move', 'Lokasi dipindahkan massal ke '.$dest);
                }
            }
        });

        return back()->with('success', $assets->count().' aset berhasil dipindahkan lokasinya.');
    }

    public function storeAttachment(Request $request, Asset $asset)
    {
        $this->authorizeAction('edit');
        $asset = $this->scopedQuery()->findOrFail($asset->id);
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store('asset-documents', 'public');
        $asset->attachments()->create([
            'label' => $data['label'] ?: $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'uploaded_by' => auth()->id(),
        ]);

        $this->event($asset, 'document_added', 'Lampiran ditambahkan: '.($data['label'] ?: $file->getClientOriginalName()));

        return back()->with('success', 'Dokumen lampiran berhasil diunggah.');
    }

    public function destroyAttachment(Asset $asset, AssetAttachment $attachment)
    {
        $this->authorizeAction('edit');
        $asset = $this->scopedQuery()->findOrFail($asset->id);
        abort_unless((int) $attachment->asset_id === (int) $asset->id, 404);
        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        return back()->with('success', 'Lampiran dihapus.');
    }

    private function formData(): array
    {
        return [
            'categories' => AssetCategory::with('fields')->where('is_active', true)->orderBy('name')->get(),
            'statuses' => AssetStatus::orderBy('sort_order')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::orderBy('name')->get(),
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(),
            'vendors' => Vendor::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'models' => AssetModel::orderBy('name')->get(),
        ];
    }

    private function validateAsset(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            'asset_tag' => ['nullable', 'string', 'max:100', 'unique:assets,asset_tag,'.($asset?->id ?? 'NULL').',id,deleted_at,NULL'],
            'name' => ['required', 'string', 'max:190'],
            'serial_number' => ['nullable', 'string', 'max:190'],
            'barcode' => ['nullable', 'string', 'max:190'],
            'category_id' => ['required', 'exists:asset_categories,id'],
            'status_id' => ['required', 'exists:asset_statuses,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'model_id' => ['nullable', 'exists:asset_models,id'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
            'invoice_number' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['required', 'numeric', 'min:0'],
            'warranty_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);
    }

    private function customValues(Request $request, AssetCategory $category, ?Asset $asset = null): array
    {
        $rules = [];
        foreach ($category->fields as $field) {
            $required = $field->is_required ? 'required' : 'nullable';
            $hasExistingFile = ! empty(($asset?->specifications ?? [])[$field->key]);
            $rules['specifications.'.$field->key] = match ($field->type) {
                'number' => [$required, 'numeric'],
                'date' => [$required, 'date'],
                'checkbox' => ['nullable', 'boolean'],
                'select' => [$required, 'in:'.implode(',', array_map(fn ($value) => str_replace(',', '', $value), $field->options ?? []))],
                'file' => [$field->is_required && ! $hasExistingFile ? 'required' : 'nullable', 'file', 'max:5120'],
                default => [$required, 'string', 'max:5000'],
            };
        }

        if ($rules) {
            $request->validate($rules);
        }

        $values = [];
        $existing = $asset?->specifications ?? [];
        foreach ($category->fields as $field) {
            if ($field->type === 'file') {
                $file = $request->file('specifications.'.$field->key);
                if ($file) {
                    $values[$field->key] = $file->store('asset-fields', 'public');
                } elseif (! empty($existing[$field->key])) {
                    $values[$field->key] = $existing[$field->key];
                }
                continue;
            }
            if ($field->type === 'checkbox') {
                $values[$field->key] = $request->boolean('specifications.'.$field->key) ? '1' : '0';
                continue;
            }
            $value = $request->input('specifications.'.$field->key);
            if ($value !== null && $value !== '') {
                $values[$field->key] = $value;
            }
        }

        return $values;
    }

    private function event(Asset $asset, string $type, string $summary): void
    {
        AssetEvent::create([
            'asset_id' => $asset->id,
            'user_id' => auth()->id(),
            'event_type' => $type,
            'summary' => $summary,
        ]);
    }

    private function storeAttachments(Request $request, Asset $asset): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('asset-documents', 'public');
            $asset->attachments()->create([
                'label' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'uploaded_by' => auth()->id(),
            ]);
        }
    }

    private function authorizeAction(string $action): void
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.'.$action), 403);
    }
}
