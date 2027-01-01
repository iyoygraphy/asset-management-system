@extends('layouts.app')
@section('title', $asset->exists ? 'Edit Aset' : 'Registrasi Aset Baru')
@section('content')
@php
    $selBranchId = old('branch_id', $asset->branch_id);
    $selBranch = $selBranchId ? $branches->firstWhere('id', $selBranchId) : null;
    $selDeptId = old('department_id', $asset->department_id);
    $selDept = $selDeptId ? $departments->firstWhere('id', $selDeptId) : null;
    $selRoomId = old('room_id', $asset->room_id);
    $selRoom = $selRoomId ? $rooms->firstWhere('id', $selRoomId) : null;
    $selEmpId = old('employee_id', $asset->employee_id);
    $selEmp = $selEmpId ? $employees->firstWhere('id', $selEmpId) : null;
    $selVendorId = old('vendor_id', $asset->vendor_id);
    $selVendor = $selVendorId ? $vendors->firstWhere('id', $selVendorId) : null;
    $selBrandId = old('brand_id', $asset->brand_id);
    $selBrand = $selBrandId ? $brands->firstWhere('id', $selBrandId) : null;
    $selModelId = old('model_id', $asset->model_id);
    $selModel = $selModelId ? $models->firstWhere('id', $selModelId) : null;
@endphp

<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Core Asset Registry</div>
            <h2 class="page-title">{{ $asset->exists ? 'Edit Aset · '.$asset->asset_tag : 'Registrasi Aset Baru' }}</h2>
        </div>
        <div class="col-auto">
            <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
</div>

<form method="post" enctype="multipart/form-data" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
    @csrf
    @if($asset->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Identitas, Lokasi & Pemegang Aset</h3></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Nama Aset</label>
                            <input name="name" class="form-control" value="{{ old('name', $asset->name) }}" placeholder="Contoh: ThinkPad X1 Carbon Gen 12" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kode Aset (otomatis jika kosong)</label>
                            <input name="asset_tag" class="form-control font-monospace" value="{{ old('asset_tag', $asset->asset_tag) }}" placeholder="{{ app_setting('asset_tag_format', '{PREFIX}-{CABANG}-{KATEGORI}-{YYYY}-{SEQ:4}') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Kategori Aset</label>
                            <select name="category_id" id="categorySelect" class="form-select select2" required>
                                <option value="">Pilih kategori...</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $asset->category_id) == $category->id)>{{ $category->code }} · {{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Status Aset</label>
                            <select name="status_id" class="form-select select2" required>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->id }}" @selected(old('status_id', $asset->status_id) == $status->id)>{{ $status->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Serial Number</label>
                            <input name="serial_number" class="form-control" value="{{ old('serial_number', $asset->serial_number) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Barcode / QR Content</label>
                            <input name="barcode" class="form-control" value="{{ old('barcode', $asset->barcode) }}" placeholder="Default mengikuti Kode Aset">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cabang</label>
                            <select id="assetBranch" name="branch_id" class="form-select select2-remote" data-lookup="branches" data-placeholder="Cari cabang...">
                                @if($selBranch)<option value="{{ $selBranch->id }}" selected>{{ $selBranch->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Departemen</label>
                            <select name="department_id" class="form-select select2-remote" data-lookup="departments" data-param-branch="#assetBranch" data-placeholder="Cari departemen...">
                                @if($selDept)<option value="{{ $selDept->id }}" selected>{{ $selDept->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ruangan</label>
                            <select name="room_id" class="form-select select2-remote" data-lookup="rooms" data-param-branch="#assetBranch" data-placeholder="Cari ruangan...">
                                @if($selRoom)<option value="{{ $selRoom->id }}" selected>{{ $selRoom->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Pemegang Aktif (Karyawan)</label>
                            <select name="employee_id" class="form-select select2-remote" data-lookup="employees" data-placeholder="Cari karyawan...">
                                @if($selEmp)<option value="{{ $selEmp->id }}" selected>{{ $selEmp->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Vendor / Supplier</label>
                            <select name="vendor_id" class="form-select select2-remote" data-lookup="vendors" data-placeholder="Cari vendor...">
                                @if($selVendor)<option value="{{ $selVendor->id }}" selected>{{ $selVendor->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Merk (Brand)</label>
                            <select id="assetBrand" name="brand_id" class="form-select select2-remote" data-lookup="brands" data-placeholder="Cari merk...">
                                @if($selBrand)<option value="{{ $selBrand->id }}" selected>{{ $selBrand->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Model</label>
                            <select name="model_id" class="form-select select2-remote" data-lookup="models" data-param-brand="#assetBrand" data-placeholder="Cari model...">
                                @if($selModel)<option value="{{ $selModel->id }}" selected>{{ $selModel->name }}</option>@endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foto Aset</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lampiran Dokumen (Invoice, Garansi, Foto Kondisi)</label>
                            <input type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="ti ti-forms me-1"></i>Spesifikasi Dinamis per Kategori</h3></div>
                <div class="card-body">
                    <div class="row g-3" id="customFields">
                        @foreach($categories as $category)
                            @foreach($category->fields as $field)
                                @php($value = old('specifications.'.$field->key, $asset->specifications[$field->key] ?? ''))
                                <div class="col-md-6 custom-field d-none" data-category="{{ $category->id }}">
                                    <label class="form-label {{ $field->is_required ? 'required' : '' }}">{{ $field->name }}</label>
                                    @if($field->type === 'select')
                                        <select name="specifications[{{ $field->key }}]" class="form-select select2" @required($field->is_required) disabled>
                                            <option value="">Pilih...</option>
                                            @foreach($field->options ?? [] as $option)
                                                <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($field->type === 'checkbox')
                                        <label class="form-check mt-2">
                                            <input type="checkbox" class="form-check-input" name="specifications[{{ $field->key }}]" value="1" @checked($value == '1' || $value === true) disabled>
                                            <span class="form-check-label">Ya / Aktif</span>
                                        </label>
                                    @elseif($field->type === 'file')
                                        <input name="specifications[{{ $field->key }}]" type="file" class="form-control" @required($field->is_required && empty($value)) disabled>
                                        @if($value)<div class="form-hint">File terunggah: <a href="{{ asset('storage/'.$value) }}" target="_blank">Lihat file</a></div>@endif
                                    @else
                                        <input name="specifications[{{ $field->key }}]" type="{{ in_array($field->type, ['date', 'number'], true) ? $field->type : 'text' }}" class="form-control" value="{{ $value }}" @required($field->is_required) disabled>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                    <div id="noCustomFields" class="text-secondary small">Pilih kategori untuk menampilkan atribut spesifikasi khusus.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Finansial & Garansi</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal Pembelian</label>
                        <input name="purchase_date" type="date" class="form-control" value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Harga Perolehan ({{ app_setting('currency_symbol', 'Rp') }})</label>
                        <input name="purchase_cost" type="number" step="0.01" min="0" class="form-control" value="{{ old('purchase_cost', $asset->purchase_cost ?? 0) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Invoice / PO</label>
                        <input name="invoice_number" class="form-control" value="{{ old('invoice_number', $asset->invoice_number) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Garansi Berlaku Sampai</label>
                        <input name="warranty_until" type="date" class="form-control" value="{{ old('warranty_until', $asset->warranty_until?->format('Y-m-d')) }}">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="4" class="form-control">{{ old('notes', $asset->notes) }}</textarea>
                    </div>
                </div>
            </div>
            <button class="btn btn-primary w-100 btn-lg" type="submit">
                <i class="ti ti-device-floppy me-1"></i>{{ $asset->exists ? 'Simpan Perubahan' : 'Daftarkan Aset' }}
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    function syncCategoryFields() {
        const selectedId = String($('#categorySelect').val() || '');
        let visibleCount = 0;
        document.querySelectorAll('.custom-field').forEach((wrapper) => {
            const match = wrapper.dataset.category === selectedId;
            wrapper.classList.toggle('d-none', !match);
            wrapper.querySelectorAll('input, select, textarea').forEach((ctrl) => {
                ctrl.disabled = !match;
            });
            if (match) visibleCount++;
        });
        document.getElementById('noCustomFields').classList.toggle('d-none', visibleCount > 0);
    }

    $('#categorySelect').on('change', syncCategoryFields);
    syncCategoryFields();
})();
</script>
@endpush
