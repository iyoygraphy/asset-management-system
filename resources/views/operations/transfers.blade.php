@extends('layouts.app')
@section('title', __('app.nav.transfers'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Asset Movement & Mutation</div>
            <h2 class="page-title">{{ __('app.nav.transfers') }}</h2>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-truck-delivery me-1"></i>Ajukan Mutasi Aset</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('transfers.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Cabang Asal</label>
                        <select id="fromBranch" name="from_branch_id" class="form-select select2" required>
                            <option value="">Pilih cabang asal...</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(auth()->user()->branch_id == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Aset yang Dimutasi</label>
                        <select name="asset_ids[]" class="form-select select2-remote" data-lookup="assets" data-param-branch="#fromBranch" data-filter="non_terminal" data-placeholder="Cari aset di cabang asal..." multiple required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Cabang Tujuan</label>
                        <select name="to_branch_id" class="form-select select2" required>
                            <option value="">Pilih cabang tujuan...</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Departemen Tujuan (opsional)</label>
                        <select name="to_department_id" class="form-select select2">
                            <option value="">Tetap / tidak diubah</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->branch ? $dept->branch->name.' · ' : '' }}{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ruangan Tujuan (opsional)</label>
                        <select name="to_room_id" class="form-select select2">
                            <option value="">Pilih saat/sebelum diterima</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->branch?->name }} · {{ $room->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan / Catatan Mutasi</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Kirim Pengajuan Mutasi</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Riwayat Mutasi & Transfer</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table js-datatable">
                        <thead>
                            <tr><th>Nomor</th><th>Rute Lokasi</th><th>Aset</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($transfers as $transfer)
                                <tr>
                                    <td class="fw-semibold">{{ $transfer->number }}</td>
                                    <td class="small">
                                        <div><strong>{{ $transfer->source?->name }}</strong> → <strong>{{ $transfer->destination?->name }}</strong></div>
                                        @if($transfer->toDepartment || $transfer->toRoom)
                                            <div class="text-secondary">{{ implode(' · ', array_filter([$transfer->toDepartment?->name, $transfer->toRoom?->name])) }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $transfer->assets->count() }} unit</td>
                                    <td>
                                        <span class="badge bg-{{ $transfer->status === 'received' ? 'success' : ($transfer->status === 'in_transit' ? 'blue' : ($transfer->status === 'rejected' ? 'danger' : 'warning')) }}-lt">
                                            {{ str($transfer->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td>{{ format_app_date($transfer->created_at) }}</td>
                                    <td class="text-nowrap">
                                        @if($transfer->status === 'pending_approval' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.approve')))
                                            <form method="post" action="{{ route('transfers.approve', $transfer) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary" title="Approve & Dispatch"><i class="ti ti-check"></i></button></form>
                                            <form method="post" action="{{ route('transfers.reject', $transfer) }}" class="d-inline" onsubmit="return confirm('Tolak mutasi ini?')">@csrf<button class="btn btn-sm btn-outline-danger" title="Tolak"><i class="ti ti-x"></i></button></form>
                                        @elseif($transfer->status === 'in_transit' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.approve') || auth()->user()->can('transfers.edit')))
                                            <form method="post" action="{{ route('transfers.receive', $transfer) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Terima</button></form>
                                        @endif
                                        <a href="{{ route('transfers.pdf', $transfer) }}" class="btn btn-sm btn-outline-primary" title="Surat Mutasi PDF"><i class="ti ti-file-type-pdf"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
