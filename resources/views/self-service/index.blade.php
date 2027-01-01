@extends('layouts.app')
@section('title', __('app.nav.my_assets'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Employee Self-Service</div>
            <h2 class="page-title">{{ __('app.nav.my_assets') }}</h2>
        </div>
    </div>
</div>

@if(! $employee)
    <div class="alert alert-warning">
        <i class="ti ti-info-circle me-2"></i>Akun login Anda belum ditautkan ke profil Karyawan di Master Organisasi. Hubungi Admin GA/IT untuk menautkan akun Anda.
    </div>
@else
    <div class="row row-cards mb-3">
        <div class="col-md-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="subheader">Pemegang Aset</div>
                    <div class="h3 mb-0 mt-1">{{ $employee->name }}</div>
                    <div class="text-secondary small">{{ $employee->employee_no ?? '—' }} · {{ $employee->department?->name ?? '—' }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="subheader">Total Aset Dipegang</div>
                    <div class="h1 mb-0 mt-1">{{ $assets->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="subheader">Riwayat Dokumen BAST</div>
                    <div class="h1 mb-0 mt-1">{{ $handovers->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title">Daftar Aset yang Anda Pegang</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table js-datatable">
                <thead>
                    <tr>
                        <th>Asset Tag</th>
                        <th>Nama Aset</th>
                        <th>Kategori</th>
                        <th>Serial Number</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assets as $asset)
                        <tr>
                            <td class="fw-semibold">{{ $asset->asset_tag }}</td>
                            <td>{{ $asset->name }}</td>
                            <td>{{ $asset->category?->name ?? '—' }}</td>
                            <td>{{ $asset->serial_number ?? '—' }}</td>
                            <td>{{ implode(' · ', array_filter([$asset->branch?->name, $asset->room?->name])) ?: '—' }}</td>
                            <td><span class="badge bg-{{ $asset->status?->color ?? 'secondary' }}-lt">{{ $asset->status?->name }}</span></td>
                            <td>
                                @if(feature_enabled('maintenance', true))
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reportIssueModal" data-asset-id="{{ $asset->id }}" data-asset-label="{{ $asset->asset_tag }} · {{ $asset->name }}">
                                        <i class="ti ti-tool me-1"></i>Lapor Kendala
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Arsip BAST Serah Terima Saya</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table js-datatable">
                <thead>
                    <tr><th>Nomor BAST</th><th>Jenis</th><th>Jumlah Aset</th><th>Status</th><th>Tanggal</th><th>Dokumen</th></tr>
                </thead>
                <tbody>
                    @foreach($handovers as $h)
                        <tr>
                            <td class="fw-semibold">{{ $h->number }}</td>
                            <td>{{ $h->type === 'checkout' ? 'Serah Terima' : 'Pengembalian' }}</td>
                            <td>{{ $h->assets->count() }} unit</td>
                            <td><span class="badge bg-{{ $h->status === 'completed' ? 'success' : 'warning' }}-lt">{{ $h->status }}</span></td>
                            <td>{{ format_app_date($h->created_at) }}</td>
                            <td><a href="{{ route('handovers.pdf', $h) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-file-type-pdf me-1"></i>Unduh BAST</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="reportIssueModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="post" action="{{ route('self-service.report') }}" class="modal-content">
                @csrf
                <input type="hidden" name="asset_id" id="issueAssetId">
                <div class="modal-header">
                    <h5 class="modal-title">Laporkan Kerusakan / Kendala Aset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Aset</label>
                        <input type="text" id="issueAssetLabel" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Judul Kendala</label>
                        <input type="text" name="title" class="form-control" placeholder="Contoh: Baterai drop / layar berkedip" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Detail Kerusakan</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Kirim Tiket Perbaikan</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
const issueModal = document.getElementById('reportIssueModal');
if (issueModal) {
    issueModal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        document.getElementById('issueAssetId').value = btn.dataset.assetId;
        document.getElementById('issueAssetLabel').value = btn.dataset.assetLabel;
    });
}
</script>
@endpush
