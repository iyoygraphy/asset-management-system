@extends('layouts.app')
@section('title', __('app.nav.maintenance'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Preventive, Corrective & Warranty Tracking</div>
            <h2 class="page-title">{{ __('app.nav.maintenance') }}</h2>
        </div>
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-md-4">
        <div class="card card-sm">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><div class="subheader">Garansi Aktif</div><div class="h2 mb-0 text-success">{{ $warrantyActive }} unit</div></div>
                <i class="ti ti-shield-check fs-1 text-success"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sm">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><div class="subheader">Garansi Berakhir (&le; {{ $warrantyDays }} hr)</div><div class="h2 mb-0 text-warning">{{ $warrantyExpiring->count() }} unit</div></div>
                <i class="ti ti-shield-exclamation fs-1 text-warning"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sm">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><div class="subheader">Garansi Sudah Habis</div><div class="h2 mb-0 text-danger">{{ $warrantyExpired }} unit</div></div>
                <i class="ti ti-shield-off fs-1 text-danger"></i>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-tool me-1"></i>Buat Tiket Maintenance</h3></div>
            <div class="card-body">
                @if($approvalEnabled && $threshold > 0)
                    <div class="alert alert-info py-2 small">
                        <i class="ti ti-info-circle me-1"></i>Biaya &ge; <strong>{{ business_money($threshold) }}</strong> memerlukan approval otomatis sesuai Rule Engine.
                    </div>
                @endif
                <form method="post" action="{{ route('maintenance.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label required">Aset</label>
                        <select class="form-select select2-remote" name="asset_id" data-lookup="assets" data-filter="non_terminal" data-placeholder="Cari aset..." required></select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Tipe Layanan</label>
                            <select name="type" id="maintType" class="form-select">
                                <option value="corrective">Corrective (Perbaikan)</option>
                                <option value="preventive">Preventive (Berkala)</option>
                            </select>
                        </div>
                        <div class="col-6" id="recurrenceWrap">
                            <label class="form-label">Jadwal Rutin</label>
                            <select name="recurrence" class="form-select">
                                <option value="none">Sekali Saja</option>
                                <option value="monthly">Bulanan</option>
                                <option value="quarterly">Kuartalan (3 Bln)</option>
                                <option value="semiannual">Semesteran (6 Bln)</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required">Judul Pekerjaan / Keluhan</label>
                        <input class="form-control" name="title" placeholder="Servis rutin / ganti LCD / kalibrasi" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Vendor / Teknisi</label>
                        <select name="vendor_id" class="form-select select2-remote" data-lookup="vendors" data-placeholder="Pilih vendor (opsional)..."></select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Jadwal Servis</label>
                            <input type="date" name="scheduled_at" class="form-control" value="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Estimasi / Biaya</label>
                            <input type="number" min="0" step="100" name="cost" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload Nota / Penawaran</label>
                        <input type="file" name="receipt" class="form-control" accept=".pdf,image/*">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Buat Tiket Maintenance</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Daftar Tiket Maintenance & Perbaikan</h3>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('maintenance.index') }}" class="btn {{ ! request('status') ? 'btn-primary' : 'btn-outline-secondary' }}">Semua</a>
                    <a href="{{ route('maintenance.index', ['status' => 'pending_approval']) }}" class="btn {{ request('status') === 'pending_approval' ? 'btn-warning' : 'btn-outline-secondary' }}">Perlu Approval</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table js-datatable">
                        <thead>
                            <tr><th>Tiket & Pekerjaan</th><th>Aset</th><th>Jadwal</th><th>Biaya</th><th>Status</th><th>Tindakan</th></tr>
                        </thead>
                        <tbody>
                            @foreach($tickets as $ticket)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $ticket->number }} <span class="badge bg-{{ $ticket->type === 'preventive' ? 'azure' : 'orange' }}-lt">{{ ucfirst($ticket->type) }}</span></div>
                                        <div class="small">{{ $ticket->title }}</div>
                                        <div class="text-secondary small">{{ $ticket->vendor?->name ?? 'Teknisi Internal' }} @if($ticket->receipt_path)· <a href="{{ asset('storage/'.$ticket->receipt_path) }}" target="_blank">Nota</a>@endif</div>
                                    </td>
                                    <td><a href="{{ route('assets.show', $ticket->asset) }}" class="fw-medium">{{ $ticket->asset?->asset_tag }}</a></td>
                                    <td class="small">{{ format_app_date($ticket->scheduled_at) }}</td>
                                    <td class="fw-medium">{{ business_money($ticket->cost) }}</td>
                                    <td>
                                        <span class="badge bg-{{ match($ticket->status) { 'completed' => 'success', 'in_progress' => 'primary', 'pending_approval' => 'warning', 'rejected', 'cancelled' => 'danger', default => 'info' } }}-lt">
                                            {{ str($ticket->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td class="text-nowrap">
                                        @if($ticket->status === 'pending_approval' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.approve')))
                                            <form method="post" action="{{ route('maintenance.approve', $ticket) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success" title="Setujui Biaya"><i class="ti ti-check"></i></button></form>
                                            <form method="post" action="{{ route('maintenance.reject', $ticket) }}" class="d-inline" onsubmit="return confirm('Tolak tiket ini?')">@csrf<button class="btn btn-sm btn-outline-danger" title="Tolak"><i class="ti ti-x"></i></button></form>
                                        @elseif(! in_array($ticket->status, ['rejected', 'cancelled'], true) && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.edit')))
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#updateTicketModal-{{ $ticket->id }}">Update</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($warrantyExpiring->isNotEmpty())
            <div class="card">
                <div class="card-header"><h3 class="card-title text-warning"><i class="ti ti-shield-exclamation me-1"></i>Aset Mendekati Akhir Garansi</h3></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Cabang</th><th>Akhir Garansi</th></tr></thead>
                        <tbody>
                            @foreach($warrantyExpiring as $wa)
                                <tr>
                                    <td><a href="{{ route('assets.show', $wa) }}" class="fw-semibold">{{ $wa->asset_tag }}</a></td>
                                    <td>{{ $wa->name }}</td>
                                    <td>{{ $wa->branch?->name ?? '—' }}</td>
                                    <td><span class="badge bg-warning-lt">{{ format_app_date($wa->warranty_until) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

@foreach($tickets as $ticket)
    <div class="modal fade" id="updateTicketModal-{{ $ticket->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form method="post" action="{{ route('maintenance.update', $ticket) }}" enctype="multipart/form-data" class="modal-content">
                @csrf @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">Perbarui Tiket {{ $ticket->number }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Status Pengerjaan</label>
                        <select name="status" class="form-select">
                            <option value="open" @selected($ticket->status === 'open')>Open</option>
                            <option value="in_progress" @selected($ticket->status === 'in_progress')>In Progress</option>
                            <option value="completed" @selected($ticket->status === 'completed')>Completed (Selesai)</option>
                            <option value="cancelled" @selected($ticket->status === 'cancelled')>Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Biaya Aktual ({{ app_setting('currency_symbol', 'Rp') }})</label>
                        <input type="number" min="0" step="100" name="cost" class="form-control" value="{{ $ticket->cost }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="completed_at" class="form-control" value="{{ $ticket->completed_at?->format('Y-m-d') }}">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Upload Nota Perbaikan Final</label>
                        <input type="file" name="receipt" class="form-control" accept=".pdf,image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
const maintType = document.getElementById('maintType');
const recWrap = document.getElementById('recurrenceWrap');
function syncMaintType() {
    recWrap.style.opacity = maintType.value === 'preventive' ? '1' : '0.45';
}
maintType?.addEventListener('change', syncMaintType);
syncMaintType();
</script>
@endpush
