@extends('layouts.app')
@section('title', __('app.nav.reports'))
@section('content')
@php
    $filterQuery = request()->only(['branch_id', 'department_id', 'category_id', 'status_id', 'date_from', 'date_to']);
@endphp
<div class="page-header mb-3">
    <div class="row align-items-center g-2">
        <div class="col">
            <div class="page-pretitle">Comprehensive Reporting & Audit Center</div>
            <h2 class="page-title">{{ __('app.nav.reports') }}</h2>
        </div>
        @if(auth()->user()->hasRole('Super Admin'))
            <div class="col-auto">
                <a href="{{ route('reports.backup') }}" class="btn btn-outline-primary">
                    <i class="ti ti-database-export me-1"></i>{{ __('app.actions.download_backup') }}
                </a>
            </div>
        @endif
    </div>
</div>

{{-- FILTER BAR (SELECT2) --}}
<form method="get" class="card card-body mb-3 py-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="row g-2 align-items-center">
        <div class="col-md-2">
            <select name="branch_id" class="form-select select2" data-placeholder="{{ __('app.filters.all_branches') }}">
                <option value="">{{ __('app.filters.all_branches') }}</option>
                @foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="department_id" class="form-select select2" data-placeholder="{{ __('app.filters.all_departments') }}">
                <option value="">{{ __('app.filters.all_departments') }}</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="category_id" class="form-select select2" data-placeholder="{{ __('app.filters.all_categories') }}">
                <option value="">{{ __('app.filters.all_categories') }}</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status_id" class="form-select select2" data-placeholder="{{ __('app.filters.all_statuses') }}">
                <option value="">{{ __('app.filters.all_statuses') }}</option>
                @foreach($statuses as $s)<option value="{{ $s->id }}" @selected(request('status_id') == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Dari tanggal">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary flex-fill" type="submit">Filter</button>
            <a href="{{ route('reports.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <ul class="nav nav-tabs card-header-tabs">
            <li class="nav-item"><a href="{{ route('reports.index', array_merge($filterQuery, ['tab' => 'valuation'])) }}" class="nav-link {{ $tab === 'valuation' ? 'active' : '' }}"><i class="ti ti-coins me-1"></i>Valuasi & Depresiasi</a></li>
            <li class="nav-item"><a href="{{ route('reports.index', array_merge($filterQuery, ['tab' => 'distribution'])) }}" class="nav-link {{ $tab === 'distribution' ? 'active' : '' }}"><i class="ti ti-building me-1"></i>Distribusi Aset</a></li>
            <li class="nav-item"><a href="{{ route('reports.index', array_merge($filterQuery, ['tab' => 'operations'])) }}" class="nav-link {{ $tab === 'operations' ? 'active' : '' }}"><i class="ti ti-tool me-1"></i>Handover, Mutasi & TCO</a></li>
            <li class="nav-item"><a href="{{ route('reports.index', array_merge($filterQuery, ['tab' => 'audit_alerts'])) }}" class="nav-link {{ $tab === 'audit_alerts' ? 'active' : '' }}"><i class="ti ti-checklist me-1"></i>Audit Fisik & Jatuh Tempo</a></li>
        </ul>
        @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.export'))
            <div class="btn-list">
                <a href="{{ route('reports.export.excel', array_merge(['type' => $tab], $filterQuery)) }}" class="btn btn-sm btn-success"><i class="ti ti-file-spreadsheet me-1"></i>Excel (.xlsx)</a>
                <a href="{{ route('reports.export.pdf', array_merge(['type' => $tab], $filterQuery)) }}" class="btn btn-sm btn-danger"><i class="ti ti-file-type-pdf me-1"></i>PDF Berlogo</a>
            </div>
        @endif
    </div>

    <div class="card-body">
        @if($tab === 'valuation')
            <div class="row row-cards mb-3">
                <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="subheader">Total Unit</div><div class="h2 mb-0">{{ $assets->count() }}</div></div></div></div>
                <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="subheader">Total Harga Perolehan</div><div class="h3 mb-0">{{ business_money($totalPurchase) }}</div></div></div></div>
                <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="subheader">Akumulasi Penyusutan</div><div class="h3 mb-0 text-danger">{{ business_money($totalDepreciation) }}</div></div></div></div>
                <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="subheader">Nilai Buku Saat Ini</div><div class="h3 mb-0 text-success">{{ business_money($totalBook) }}</div></div></div></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter js-datatable" data-page-length="25">
                    <thead>
                        <tr><th>Asset Tag</th><th>Nama Aset</th><th>Kategori</th><th>Status</th><th>Cabang</th><th>Tgl Beli</th><th>Harga Perolehan</th><th>Penyusutan</th><th>Nilai Buku</th></tr>
                    </thead>
                    <tbody>
                        @foreach($assets as $asset)
                            <tr>
                                <td class="font-monospace"><a href="{{ route('assets.show', $asset) }}">{{ $asset->asset_tag }}</a></td>
                                <td>{{ $asset->name }}</td>
                                <td>{{ $asset->category?->name }}</td>
                                <td><span class="badge bg-{{ $asset->status?->color ?? 'secondary' }}-lt">{{ $asset->status?->name }}</span></td>
                                <td>{{ $asset->branch?->name ?? '—' }}</td>
                                <td>{{ format_app_date($asset->purchase_date) }}</td>
                                <td data-order="{{ $asset->purchase_cost }}">{{ business_money($asset->purchase_cost) }}</td>
                                <td data-order="{{ $asset->accumulatedDepreciation() }}">{{ business_money($asset->accumulatedDepreciation()) }}</td>
                                <td data-order="{{ $asset->bookValue() }}" class="fw-semibold">{{ business_money($asset->bookValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @elseif($tab === 'distribution')
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <h4>Ringkasan per Cabang</h4>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Cabang</th><th class="text-end">Unit</th><th class="text-end">Nilai Buku</th></tr></thead>
                        <tbody>
                            @foreach($distributionByBranch as $row)
                                <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['count'] }}</td><td class="text-end">{{ business_money($row['book_value']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="col-md-6">
                    <h4>Ringkasan per Departemen</h4>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Departemen</th><th class="text-end">Unit</th><th class="text-end">Nilai Buku</th></tr></thead>
                        <tbody>
                            @foreach($distributionByDept as $row)
                                <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['count'] }}</td><td class="text-end">{{ business_money($row['book_value']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter js-datatable" data-page-length="25">
                    <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Cabang</th><th>Departemen</th><th>Ruangan</th><th>Pemegang</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($assets as $asset)
                            <tr>
                                <td class="font-monospace">{{ $asset->asset_tag }}</td>
                                <td>{{ $asset->name }}</td>
                                <td>{{ $asset->branch?->name ?? '—' }}</td>
                                <td>{{ $asset->department?->name ?? '—' }}</td>
                                <td>{{ $asset->room?->name ?? '—' }}</td>
                                <td>{{ $asset->employee?->name ?? 'Belum Ditugaskan' }}</td>
                                <td><span class="badge bg-{{ $asset->status?->color ?? 'secondary' }}-lt">{{ $asset->status?->name }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @elseif($tab === 'operations')
            <div class="row row-cards mb-3">
                <div class="col-md-4"><div class="card card-sm"><div class="card-body"><div class="subheader">Total BAST Handover</div><div class="h2 mb-0">{{ $handovers->count() }}</div></div></div></div>
                <div class="col-md-4"><div class="card card-sm"><div class="card-body"><div class="subheader">Total Mutasi / Transfer</div><div class="h2 mb-0">{{ $transfers->count() }}</div></div></div></div>
                <div class="col-md-4"><div class="card card-sm"><div class="card-body"><div class="subheader">Total Biaya Maintenance</div><div class="h2 mb-0 text-warning">{{ business_money($totalMaintenance) }}</div></div></div></div>
            </div>
            <h4 class="mb-2">Laporan Total Cost of Ownership (TCO) per Aset</h4>
            <div class="table-responsive mb-4">
                <table class="table table-vcenter js-datatable">
                    <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Harga Perolehan</th><th>Biaya Maintenance</th><th>TCO</th><th>Nilai Buku</th></tr></thead>
                    <tbody>
                        @foreach($assets as $asset)
                            <tr>
                                <td class="font-monospace">{{ $asset->asset_tag }}</td>
                                <td>{{ $asset->name }}</td>
                                <td data-order="{{ $asset->purchase_cost }}">{{ business_money($asset->purchase_cost) }}</td>
                                <td data-order="{{ $asset->totalMaintenanceCost() }}">{{ business_money($asset->totalMaintenanceCost()) }}</td>
                                <td data-order="{{ $asset->totalCostOfOwnership() }}" class="fw-semibold">{{ business_money($asset->totalCostOfOwnership()) }}</td>
                                <td data-order="{{ $asset->bookValue() }}">{{ business_money($asset->bookValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <h4 class="mb-2">Riwayat Tiket Maintenance ({{ $maintenanceTickets->count() }})</h4>
            <div class="table-responsive">
                <table class="table table-vcenter js-datatable">
                    <thead><tr><th>Nomor</th><th>Aset</th><th>Tipe</th><th>Vendor</th><th>Biaya</th><th>Status</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @foreach($maintenanceTickets as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->number }}</td>
                                <td>{{ $t->asset?->asset_tag }} · {{ $t->asset?->name }}</td>
                                <td>{{ ucfirst($t->type) }}</td>
                                <td>{{ $t->vendor?->name ?? 'Internal' }}</td>
                                <td data-order="{{ $t->cost }}">{{ business_money($t->cost) }}</td>
                                <td>{{ $t->status }}</td>
                                <td>{{ format_app_date($t->scheduled_at) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @elseif($tab === 'audit_alerts')
            <h4 class="mb-2">Daftar Garansi, Servis Rutin, Dokumen & Audit Mendekati Jatuh Tempo ({{ $alerts->count() }})</h4>
            <div class="table-responsive mb-4">
                <table class="table table-vcenter js-datatable">
                    <thead><tr><th>Tipe</th><th>Item / Aset</th><th>Detail</th><th>Jatuh Tempo</th><th>Sisa Hari</th></tr></thead>
                    <tbody>
                        @foreach($alerts as $al)
                            <tr>
                                <td><span class="badge bg-{{ $al['badge'] }}-lt">{{ $al['type_label'] }}</span></td>
                                <td><a href="{{ $al['url'] }}" class="fw-medium">{{ $al['title'] }}</a></td>
                                <td class="small">{{ $al['subtitle'] }}</td>
                                <td>{{ format_app_date($al['due_date']) }}</td>
                                <td class="{{ $al['days_left'] < 0 ? 'text-danger fw-bold' : '' }}">{{ $al['days_left'] < 0 ? 'Lewat '.abs($al['days_left']).' hr' : 'H-'.$al['days_left'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h4 class="mb-2">Ringkasan Sesi Audit Fisik ({{ $auditSessions->count() }})</h4>
            <div class="table-responsive">
                <table class="table table-vcenter js-datatable">
                    <thead><tr><th>Nomor</th><th>Nama Sesi</th><th>Cabang</th><th>Status</th><th>Verified</th><th>Damaged</th><th>Misplaced</th><th>Missing</th><th>PDF</th></tr></thead>
                    <tbody>
                        @foreach($auditSessions as $s)
                            <tr>
                                <td class="font-monospace">{{ $s->number }}</td>
                                <td><a href="{{ route('audits.show', $s) }}" class="fw-medium">{{ $s->name }}</a></td>
                                <td>{{ $s->branch?->name ?? 'Semua' }}</td>
                                <td><span class="badge bg-{{ $s->status === 'completed' ? 'success' : 'blue' }}-lt">{{ $s->status }}</span></td>
                                <td class="text-success fw-semibold">{{ $s->results->where('result', 'verified')->count() }}</td>
                                <td class="text-warning">{{ $s->results->where('result', 'damaged')->count() }}</td>
                                <td class="text-orange">{{ $s->results->where('result', 'misplaced')->count() }}</td>
                                <td class="text-danger fw-semibold">{{ $s->results->where('result', 'missing')->count() }}</td>
                                <td><a href="{{ route('audits.pdf', $s) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-file-type-pdf"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
