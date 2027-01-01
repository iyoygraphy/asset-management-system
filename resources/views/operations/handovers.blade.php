@extends('layouts.app')
@section('title', __('app.nav.handovers'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Check-Out, Check-In & BAST Digital</div>
            <h2 class="page-title">{{ __('app.nav.handovers') }}</h2>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-file-certificate me-1"></i>Buat Berita Acara (BAST)</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('handovers.store') }}" enctype="multipart/form-data" id="handoverForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Jenis Transaksi</label>
                        <select class="form-select" name="type" id="handoverType">
                            <option value="checkout">Check-Out / Serah Terima ke Pemegang</option>
                            <option value="checkin">Check-In / Pengembalian Aset</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Pilih Aset (1 atau banyak)</label>
                        <select class="form-select select2-remote" name="asset_ids[]" data-lookup="assets" data-filter="non_terminal" data-placeholder="Cari kode atau nama aset..." multiple required></select>
                    </div>
                    <div class="mb-3" id="checkoutEmployeeWrap">
                        <label class="form-label">Karyawan Penerima</label>
                        <select class="form-select select2-remote" name="employee_id" data-lookup="employees" data-placeholder="Cari karyawan..."></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi / Ruangan</label>
                        <select class="form-select select2-remote" name="room_id" data-lookup="rooms" data-placeholder="Cari ruangan (opsional)..."></select>
                    </div>

                    <div id="checkoutFields">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Kondisi Awal</label>
                                <select name="condition_before" class="form-select">
                                    <option value="Baik">Baik</option>
                                    <option value="Rusak ringan">Rusak Ringan</option>
                                    <option value="Baru">Baru / Segel</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tgl Kembali (Peminjaman)</label>
                                <input type="date" name="due_back_at" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div id="checkinFields" class="d-none">
                        <div class="mb-3">
                            <label class="form-label required">Kondisi Barang Saat Kembali</label>
                            <select name="condition_after" id="conditionAfter" class="form-select">
                                <option value="Baik">Baik</option>
                                <option value="Rusak ringan">Rusak Ringan</option>
                                <option value="Rusak berat">Rusak Berat</option>
                            </select>
                        </div>
                        @if(feature_enabled('maintenance', true))
                            <div class="mb-3 d-none" id="autoMaintWrap">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_maintenance" value="1" checked>
                                    <span class="form-check-label text-warning fw-medium">Otomatis buat tiket Maintenance untuk perbaikan aset rusak ini</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label {{ feature_enabled('require_photo', false) ? 'required' : '' }}">Foto Bukti Kondisi</label>
                        <input type="file" name="photo" class="form-control" accept="image/*" capture="environment" @required(feature_enabled('require_photo', false))>
                    </div>

                    <div class="mb-3">
                        <label class="form-label {{ feature_enabled('require_signature', false) ? 'required' : '' }}">Tanda Tangan Digital (Layar HP / Laptop)</label>
                        <canvas id="signatureCanvas" class="signature-canvas"></canvas>
                        <input type="hidden" name="signature" id="signatureData">
                        <button class="btn btn-sm btn-outline-secondary mt-2" type="button" id="clearSignature"><i class="ti ti-eraser me-1"></i>Bersihkan Tanda Tangan</button>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Serah Terima</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Kelengkapan charger, tas, kunci, dll."></textarea>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="ti ti-check me-1"></i>Simpan & Terbitkan BAST</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Riwayat Handover & BAST</h3>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('handovers.index') }}" class="btn {{ ! request('status') ? 'btn-primary' : 'btn-outline-secondary' }}">Semua</a>
                    <a href="{{ route('handovers.index', ['status' => 'pending']) }}" class="btn {{ request('status') === 'pending' ? 'btn-warning' : 'btn-outline-secondary' }}">Pending</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table js-datatable">
                        <thead>
                            <tr><th>Nomor BAST</th><th>Tipe</th><th>Penerima</th><th>Aset</th><th>Kondisi</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($handovers as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->number }}</div>
                                        <div class="text-secondary small">{{ format_app_date($item->created_at) }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $item->type === 'checkout' ? 'azure' : 'teal' }}-lt">
                                            {{ $item->type === 'checkout' ? 'Check-Out' : 'Check-In' }}
                                        </span>
                                    </td>
                                    <td>{{ $item->employee?->name ?? ($item->room?->name ?? '—') }}</td>
                                    <td>{{ $item->assets->count() }} unit</td>
                                    <td class="small">{{ $item->type === 'checkout' ? ($item->condition_before ?? '—') : ($item->condition_after ?? '—') }}</td>
                                    <td>
                                        <span class="badge bg-{{ $item->status === 'completed' ? 'success' : ($item->status === 'pending' ? 'warning' : 'danger') }}-lt">{{ ucfirst($item->status) }}</span>
                                    </td>
                                    <td class="text-nowrap">
                                        @if($item->status === 'pending' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.approve')))
                                            <form method="post" action="{{ route('handovers.approve', $item) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success" title="Approve"><i class="ti ti-check"></i></button></form>
                                            <form method="post" action="{{ route('handovers.reject', $item) }}" class="d-inline" onsubmit="return confirm('Tolak pengajuan BAST ini?')">@csrf<button class="btn btn-sm btn-outline-danger" title="Tolak"><i class="ti ti-x"></i></button></form>
                                        @endif
                                        <a href="{{ route('handovers.pdf', $item) }}" class="btn btn-sm btn-outline-primary" title="Unduh BAST PDF"><i class="ti ti-file-type-pdf"></i></a>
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

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@5.0.4/dist/signature_pad.umd.min.js"></script>
<script>
(() => {
    const canvas = document.getElementById('signatureCanvas');
    const pad = new SignaturePad(canvas, { minWidth: 1, maxWidth: 2.2 });

    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        pad.clear();
    }
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();

    document.getElementById('clearSignature').addEventListener('click', () => pad.clear());
    document.getElementById('handoverForm').addEventListener('submit', () => {
        document.getElementById('signatureData').value = pad.isEmpty() ? '' : pad.toDataURL('image/png');
    });

    const typeSel = document.getElementById('handoverType');
    const checkoutFields = document.getElementById('checkoutFields');
    const checkinFields = document.getElementById('checkinFields');
    const condAfter = document.getElementById('conditionAfter');
    const autoMaint = document.getElementById('autoMaintWrap');

    function syncType() {
        const isIn = typeSel.value === 'checkin';
        checkoutFields.classList.toggle('d-none', isIn);
        checkinFields.classList.toggle('d-none', !isIn);
        syncCondition();
    }

    function syncCondition() {
        if (!autoMaint || !condAfter) return;
        const damaged = condAfter.value === 'Rusak ringan' || condAfter.value === 'Rusak berat';
        autoMaint.classList.toggle('d-none', !damaged);
    }

    typeSel.addEventListener('change', syncType);
    condAfter?.addEventListener('change', syncCondition);
    syncType();
})();
</script>
@endpush
