@extends('layouts.app')
@section('title', $audit->number.' · '.$audit->name)
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center g-2">
        <div class="col">
            <div class="page-pretitle">{{ $audit->number }} · {{ implode(' · ', array_filter([$audit->branch?->name, $audit->room?->name, $audit->category?->name])) ?: 'Semua Aset' }}</div>
            <h2 class="page-title">{{ $audit->name }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <div class="btn-list">
                <a href="{{ route('audits.index') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Kembali</a>
                <a href="{{ route('audits.pdf', $audit) }}" class="btn btn-outline-primary"><i class="ti ti-file-type-pdf me-1"></i>Laporan Audit PDF</a>
                @if($audit->status === 'in_progress' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.edit')))
                    @if($unscannedAssets->isNotEmpty())
                        <form method="post" action="{{ route('audits.mark_missing', $audit) }}" class="d-inline" onsubmit="return confirm('Tandai {{ $unscannedAssets->count() }} aset yang belum terpindai sebagai Hilang (Missing)?')">
                            @csrf
                            <button class="btn btn-outline-danger" type="submit">Tandai Unscanned = Hilang</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('audits.close', $audit) }}" class="d-inline" onsubmit="return confirm('Tutup sesi audit ini?')">
                        @csrf
                        <button class="btn btn-success" type="submit"><i class="ti ti-lock me-1"></i>Tutup Sesi Audit</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- REAL-TIME SUMMARY KPIs --}}
<div class="row row-cards mb-3">
    <div class="col-6 col-md"><div class="card card-sm"><div class="card-body"><div class="subheader">Progres Audit</div><div class="h2 mb-1">{{ $percent }}%</div><div class="progress progress-sm"><div class="progress-bar bg-primary" style="width:{{ $percent }}%"></div></div><div class="small text-secondary mt-1">{{ $scannedCount }} / {{ $expectedCount }} target</div></div></div></div>
    <div class="col-6 col-md"><div class="card card-sm"><div class="card-body"><div class="subheader text-success">Verified (Sesuai)</div><div class="h1 mb-0 text-success">{{ $verifiedResults->count() }}</div></div></div></div>
    <div class="col-6 col-md"><div class="card card-sm"><div class="card-body"><div class="subheader text-warning">Rusak (Damaged)</div><div class="h1 mb-0 text-warning">{{ $damagedResults->count() }}</div></div></div></div>
    <div class="col-6 col-md"><div class="card card-sm"><div class="card-body"><div class="subheader text-orange">Salah Lokasi</div><div class="h1 mb-0 text-orange">{{ $misplacedResults->count() }}</div></div></div></div>
    <div class="col-6 col-md"><div class="card card-sm"><div class="card-body"><div class="subheader text-danger">Hilang / Belum Discan</div><div class="h1 mb-0 text-danger">{{ $missingResults->count() + $unscannedAssets->count() }}</div></div></div></div>
</div>

<div class="row row-cards">
    @if($audit->status === 'in_progress')
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="ti ti-qrcode me-1"></i>Camera / Barcode Audit Scanner</h3></div>
                <div class="card-body">
                    <div id="auditReader" class="scanner-frame mb-2"></div>
                    <div class="d-flex gap-2 mb-3">
                        <button class="btn btn-sm btn-outline-primary flex-fill" id="startAuditCamera" type="button"><i class="ti ti-camera me-1"></i>Mulai Kamera</button>
                        <button class="btn btn-sm btn-outline-secondary" id="stopAuditCamera" type="button" disabled>Stop</button>
                    </div>
                    <form id="auditScanForm" method="post" action="{{ route('audits.scan', $audit) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label required">Kode Aset (Kamera / Scanner USB / Ketik)</label>
                            <input name="code" class="form-control form-control-lg font-monospace" id="auditCode" placeholder="Scan QR / Barcode..." autofocus required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label required">Hasil Cek Fisik</label>
                            <select name="result" class="form-select">
                                <option value="verified">Sesuai (Verified)</option>
                                <option value="damaged">Rusak (Damaged)</option>
                                <option value="misplaced">Salah Lokasi (Misplaced)</option>
                                <option value="missing">Hilang (Missing)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Lokasi Aktual Ditemukan</label>
                            <input name="observed_location" class="form-control" placeholder="Contoh: Ruang Meeting Lt. 3">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Catatan Auditor</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Foto Bukti Fisik</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" capture="environment">
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="ti ti-check me-1"></i>Catat Hasil Cek Fisik</button>
                    </form>
                    <div id="auditFeedback" class="mt-3"></div>
                </div>
            </div>
        </div>
    @endif

    <div class="{{ $audit->status === 'in_progress' ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                    <li class="nav-item"><a href="#aud-all" class="nav-link active" data-bs-toggle="tab">Terpindai ({{ $audit->results->count() }})</a></li>
                    <li class="nav-item"><a href="#aud-verified" class="nav-link" data-bs-toggle="tab">Verified ({{ $verifiedResults->count() }})</a></li>
                    <li class="nav-item"><a href="#aud-misplaced" class="nav-link" data-bs-toggle="tab">Misplaced / Rusak ({{ $misplacedResults->count() + $damagedResults->count() }})</a></li>
                    <li class="nav-item"><a href="#aud-missing" class="nav-link text-danger" data-bs-toggle="tab">Missing / Belum Discan ({{ $missingResults->count() + $unscannedAssets->count() }})</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <div class="tab-pane active show" id="aud-all">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Hasil</th><th>Lokasi Cek</th><th>Catatan</th><th>Bukti</th></tr></thead>
                                <tbody>
                                    @foreach($audit->results as $res)
                                        <tr>
                                            <td class="fw-semibold font-monospace">{{ $res->asset?->asset_tag }}</td>
                                            <td>{{ $res->asset?->name }}</td>
                                            <td><span class="badge bg-{{ match($res->result) { 'verified' => 'success', 'damaged' => 'warning', 'misplaced' => 'orange', default => 'danger' } }}-lt">{{ strtoupper($res->result) }}</span></td>
                                            <td>{{ $res->observed_location ?? '—' }}</td>
                                            <td class="small">{{ $res->notes ?? '—' }}</td>
                                            <td>@if($res->photo_path)<a href="{{ asset('storage/'.$res->photo_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Foto</a>@else — @endif</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane" id="aud-verified">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Lokasi</th><th>Waktu Cek</th></tr></thead>
                                <tbody>
                                    @foreach($verifiedResults as $res)
                                        <tr>
                                            <td class="fw-semibold font-monospace">{{ $res->asset?->asset_tag }}</td>
                                            <td>{{ $res->asset?->name }}</td>
                                            <td>{{ $res->observed_location ?: implode(' · ', array_filter([$res->asset?->branch?->name, $res->asset?->room?->name])) }}</td>
                                            <td>{{ format_app_date($res->updated_at, true) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane" id="aud-misplaced">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Status</th><th>Lokasi Tercatat</th><th>Lokasi Ditemukan</th><th>Catatan</th></tr></thead>
                                <tbody>
                                    @foreach($misplacedResults->merge($damagedResults) as $res)
                                        <tr>
                                            <td class="fw-semibold font-monospace">{{ $res->asset?->asset_tag }}</td>
                                            <td>{{ $res->asset?->name }}</td>
                                            <td><span class="badge bg-{{ $res->result === 'damaged' ? 'warning' : 'orange' }}-lt">{{ strtoupper($res->result) }}</span></td>
                                            <td class="small">{{ implode(' · ', array_filter([$res->asset?->branch?->name, $res->asset?->room?->name])) ?: '—' }}</td>
                                            <td class="small fw-medium">{{ $res->observed_location ?? '—' }}</td>
                                            <td class="small">{{ $res->notes ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane" id="aud-missing">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Asset Tag</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi Tercatat</th><th>Pemegang</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach($missingResults as $res)
                                        <tr>
                                            <td class="fw-semibold font-monospace">{{ $res->asset?->asset_tag }}</td>
                                            <td>{{ $res->asset?->name }}</td>
                                            <td>{{ $res->asset?->category?->name }}</td>
                                            <td class="small">{{ implode(' · ', array_filter([$res->asset?->branch?->name, $res->asset?->room?->name])) ?: '—' }}</td>
                                            <td>{{ $res->asset?->employee?->name ?? '—' }}</td>
                                            <td><span class="badge bg-danger-lt">MISSING (Tercatat)</span></td>
                                        </tr>
                                    @endforeach
                                    @foreach($unscannedAssets as $ua)
                                        <tr>
                                            <td class="fw-semibold font-monospace">{{ $ua->asset_tag }}</td>
                                            <td>{{ $ua->name }}</td>
                                            <td>{{ $ua->category?->name }}</td>
                                            <td class="small">{{ implode(' · ', array_filter([$ua->branch?->name, $ua->room?->name])) ?: '—' }}</td>
                                            <td>{{ $ua->employee?->name ?? '—' }}</td>
                                            <td><span class="badge bg-secondary-lt">Belum Discan</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const form = document.getElementById('auditScanForm');
    if (!form) return;
    let camera = null;
    let lastCode = '';
    let lastTime = 0;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = new FormData(form);
        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json',
            },
            body: data,
        });
        const payload = await res.json();
        const feedback = document.getElementById('auditFeedback');
        feedback.className = 'alert ' + (res.ok ? 'alert-success' : 'alert-danger');
        feedback.textContent = res.ok
            ? `${payload.asset} dicatat (${payload.result.toUpperCase()}). Progres: ${payload.percent}%`
            : (payload.message || 'Gagal mencatat scan.');
        if (res.ok) {
            document.getElementById('auditCode').value = '';
            setTimeout(() => location.reload(), 650);
        }
    });

    const startBtn = document.getElementById('startAuditCamera');
    const stopBtn = document.getElementById('stopAuditCamera');

    startBtn?.addEventListener('click', async () => {
        camera = new Html5Qrcode('auditReader');
        try {
            await camera.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (text) => {
                const now = Date.now();
                if (text === lastCode && now - lastTime < 2500) return;
                lastCode = text;
                lastTime = now;
                document.getElementById('auditCode').value = text;
                form.requestSubmit();
            });
            startBtn.disabled = true;
            stopBtn.disabled = false;
        } catch (err) {
            const fb = document.getElementById('auditFeedback');
            fb.className = 'alert alert-warning';
            fb.textContent = `Kamera gagal dibuka: ${err}`;
        }
    });

    stopBtn?.addEventListener('click', async () => {
        if (camera) {
            await camera.stop();
            camera.clear();
            camera = null;
        }
        startBtn.disabled = false;
        stopBtn.disabled = true;
    });
})();
</script>
@endpush
