@extends('layouts.app')
@section('title', __('app.nav.assets'))
@section('content')
<div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
        <div class="col">
            <div class="page-pretitle">Core Asset Registry</div>
            <h2 class="page-title">{{ __('app.nav.assets') }}</h2>
        </div>
        <div class="col-auto ms-auto d-print-none">
            <div class="btn-list">
                @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.create'))
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="ti ti-file-import me-1"></i>{{ __('app.actions.import') }}
                    </button>
                    <a href="{{ route('assets.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i>{{ __('app.actions.add_asset') }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@if(session('import_errors') && count(session('import_errors')) > 0)
    <div class="alert alert-warning alert-dismissible" role="alert">
        <div class="fw-bold mb-1"><i class="ti ti-alert-triangle me-1"></i>Detail Baris Gagal Import ({{ count(session('import_errors')) }}):</div>
        <ul class="mb-0 small">
            @foreach(session('import_errors') as $err)
                <li>Baris {{ $err['row'] }}: {{ $err['message'] }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card">
    <div class="card-header border-bottom-0 pb-0">
        <div class="row g-2 w-100 align-items-center">
            <div class="col-md-3">
                <select id="filter-category" class="form-select select2" data-placeholder="{{ __('app.filters.all_categories') }}">
                    <option value="">{{ __('app.filters.all_categories') }}</option>
                    @foreach($categories as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select id="filter-branch" class="form-select select2" data-placeholder="{{ __('app.filters.all_branches') }}">
                    <option value="">{{ __('app.filters.all_branches') }}</option>
                    @foreach($branches as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select id="filter-department" class="form-select select2" data-placeholder="{{ __('app.filters.all_departments') }}">
                    <option value="">{{ __('app.filters.all_departments') }}</option>
                    @foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select id="filter-status" class="form-select select2" data-placeholder="{{ __('app.filters.all_statuses') }}">
                    <option value="">{{ __('app.filters.all_statuses') }}</option>
                    @foreach($statuses as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="text-secondary small">
                <i class="ti ti-database me-1"></i>Yajra DataTables Server-Side Processing aktif ·
                <span id="selectedCountBadge" class="badge bg-primary-lt d-none">0 dipilih</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="dropdown">
                    <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button">
                        <i class="ti ti-checklist me-1"></i>{{ __('app.actions.bulk_actions') }}
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <button type="button" class="dropdown-item" id="printSelected">
                            <i class="ti ti-qrcode me-2"></i>{{ __('app.actions.print_labels') }}
                        </button>
                        @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.edit'))
                            <button type="button" class="dropdown-item" id="openBulkMove">
                                <i class="ti ti-map-pin-share me-2"></i>{{ __('app.actions.bulk_move') }}
                            </button>
                            <button type="button" class="dropdown-item" id="openBulkStatus">
                                <i class="ti ti-tag me-2"></i>{{ __('app.actions.bulk_status') }}
                            </button>
                        @endif
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button">
                        <i class="ti ti-columns me-1"></i>{{ __('app.actions.columns') }}
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-2" id="columnToggles" style="min-width:190px;"></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table id="assetsTable" class="table table-vcenter card-table table-striped">
                <thead>
                    <tr>
                        <th style="width:30px;"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                        <th>Asset Tag</th>
                        <th>Nama Aset</th>
                        <th>Serial</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Lokasi</th>
                        <th>Pemegang</th>
                        <th>Harga Beli</th>
                        @if(feature_enabled('depreciation', true))<th>Nilai Buku</th>@endif
                        <th>Garansi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

{{-- IMPORT EXCEL / CSV MODAL --}}
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="{{ route('assets.import') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-file-import me-1"></i>Import Massal Aset (Excel / CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary small">Unduh template terlebih dahulu, isi data aset (kosongkan <code>asset_tag</code> untuk penomoran otomatis), lalu unggah file di bawah ini.</p>
                <div class="d-flex gap-2 mb-3">
                    <a href="{{ route('assets.import.template.xlsx') }}" class="btn btn-sm btn-outline-success"><i class="ti ti-file-spreadsheet me-1"></i>Template Excel (.xlsx)</a>
                    <a href="{{ route('assets.import.template') }}" class="btn btn-sm btn-outline-secondary"><i class="ti ti-file-text me-1"></i>Template CSV (.csv)</a>
                </div>
                <label class="form-label required">Pilih File Excel / CSV</label>
                <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Mulai Import</button>
            </div>
        </form>
    </div>
</div>

{{-- BULK MOVE LOCATION MODAL (Select2 with dropdownParent) --}}
<div class="modal fade" id="bulkMoveModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="{{ route('assets.bulk') }}" class="modal-content" id="bulkMoveForm">
            @csrf
            <input type="hidden" name="action" value="move">
            <div id="bulkMoveIds"></div>
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-map-pin-share me-1"></i>Pindah Lokasi Massal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small" id="bulkMoveSummary"></div>
                <div class="mb-3">
                    <label class="form-label">Cabang Tujuan</label>
                    <select name="branch_id" class="form-select select2" data-placeholder="Pilih cabang">
                        <option value="">Tidak diubah</option>
                        @foreach($branches as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Departemen Tujuan</label>
                    <select name="department_id" class="form-select select2" data-placeholder="Pilih departemen">
                        <option value="">Tidak diubah</option>
                        @foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label">Ruangan Tujuan</label>
                    <select name="room_id" class="form-select select2" data-placeholder="Pilih ruangan">
                        <option value="">Tidak diubah</option>
                        @foreach($rooms as $item)<option value="{{ $item->id }}">{{ $item->branch?->name }} · {{ $item->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Pindahkan Aset</button>
            </div>
        </form>
    </div>
</div>

{{-- BULK STATUS CHANGE MODAL (Select2 with dropdownParent) --}}
<div class="modal fade" id="bulkStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="{{ route('assets.bulk') }}" class="modal-content" id="bulkStatusForm">
            @csrf
            <input type="hidden" name="action" value="status">
            <div id="bulkStatusIds"></div>
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-tag me-1"></i>Ubah Status Massal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small" id="bulkStatusSummary"></div>
                <div class="mb-0">
                    <label class="form-label required">Status Baru</label>
                    <select name="status_id" class="form-select select2" required>
                        @foreach($statuses as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Ubah Status</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const showDep = @json(feature_enabled('depreciation', true));
    const columns = [
        { data: 'select', orderable: false, searchable: false },
        { data: 'asset_tag', name: 'asset_tag' },
        { data: 'name', name: 'name' },
        { data: 'serial_number', name: 'serial_number', defaultContent: '—' },
        { data: 'category_name', name: 'category_name', orderable: false, searchable: false },
        { data: 'status_badge', name: 'status_badge', orderable: false, searchable: false },
        { data: 'location', name: 'location', orderable: false, searchable: false },
        { data: 'holder', name: 'holder', orderable: false, searchable: false },
        { data: 'purchase_cost_formatted', name: 'purchase_cost' },
    ];
    if (showDep) {
        columns.push({ data: 'book_value', name: 'book_value', orderable: false, searchable: false });
    }
    columns.push(
        { data: 'warranty_formatted', name: 'warranty_until' },
        { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
    );

    const table = new DataTable('#assetsTable', {
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ajax: {
            url: @json(route('assets.index')),
            data: (d) => {
                d.category_id = $('#filter-category').val();
                d.branch_id = $('#filter-branch').val();
                d.department_id = $('#filter-department').val();
                d.status_id = $('#filter-status').val();
            }
        },
        columns,
        order: [[1, 'asc']],
        pageLength: 25,
        language: window.dtLanguage,
    });

    $('#filter-category, #filter-branch, #filter-department, #filter-status').on('change', () => table.ajax.reload());

    // Column Visibility Toggles
    const lastIdx = columns.length - 1;
    document.querySelectorAll('#assetsTable thead th').forEach((th, i) => {
        if (i === 0 || i === lastIdx) return;
        const label = document.createElement('label');
        label.className = 'dropdown-item d-flex align-items-center gap-2 cursor-pointer';
        label.innerHTML = `<input class="form-check-input m-0" type="checkbox" checked> <span>${th.textContent}</span>`;
        label.querySelector('input').addEventListener('change', (e) => table.column(i).visible(e.target.checked));
        document.getElementById('columnToggles').append(label);
    });

    function getSelectedIds() {
        return [...document.querySelectorAll('.row-select:checked')].map((box) => box.value);
    }

    function updateSelectedBadge() {
        const count = getSelectedIds().length;
        const badge = document.getElementById('selectedCountBadge');
        badge.textContent = `${count} dipilih`;
        badge.classList.toggle('d-none', count === 0);
    }

    document.getElementById('selectAll').addEventListener('change', (e) => {
        document.querySelectorAll('.row-select').forEach((box) => { box.checked = e.target.checked; });
        updateSelectedBadge();
    });

    document.getElementById('assetsTable').addEventListener('change', (e) => {
        if (e.target.classList.contains('row-select')) updateSelectedBadge();
    });

    document.getElementById('printSelected').addEventListener('click', () => {
        const ids = getSelectedIds();
        if (!ids.length) { alert('Pilih setidaknya satu aset terlebih dahulu.'); return; }
        const params = new URLSearchParams();
        ids.forEach((id) => params.append('ids[]', id));
        window.open(@json(route('assets.labels')) + '?' + params.toString(), '_blank');
    });

    function openBulkModal(modalId, idsContainerId, summaryId) {
        const ids = getSelectedIds();
        if (!ids.length) { alert('Pilih setidaknya satu aset terlebih dahulu.'); return; }
        const container = document.getElementById(idsContainerId);
        container.innerHTML = ids.map((id) => `<input type="hidden" name="asset_ids[]" value="${id}">`).join('');
        document.getElementById(summaryId).textContent = `${ids.length} aset terpilih akan diperbarui sekaligus.`;
        window.openModal(modalId);
    }

    document.getElementById('openBulkMove')?.addEventListener('click', () => openBulkModal('bulkMoveModal', 'bulkMoveIds', 'bulkMoveSummary'));
    document.getElementById('openBulkStatus')?.addEventListener('click', () => openBulkModal('bulkStatusModal', 'bulkStatusIds', 'bulkStatusSummary'));
})();
</script>
@endpush
