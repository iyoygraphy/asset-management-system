@extends('layouts.app')
@section('title', $asset->asset_tag.' · '.$asset->name)
@section('content')
<div class="page-header mb-3 d-print-none">
    <div class="row align-items-center g-2">
        <div class="col">
            <div class="page-pretitle">Profil Aset 360° · {{ $asset->asset_tag }}</div>
            <h2 class="page-title">{{ $asset->name }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <div class="btn-list">
                <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Kembali</a>
                <a href="{{ route('assets.labels', ['ids' => [$asset->id]]) }}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-qrcode me-1"></i>Cetak Stiker</a>
                @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.edit'))
                    <a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary"><i class="ti ti-pencil me-1"></i>Edit Aset</a>
                @endif
                @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.delete'))
                    <form method="post" action="{{ route('assets.destroy', $asset) }}" class="d-inline" onsubmit="return confirm('Arsipkan aset ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger" type="submit"><i class="ti ti-trash"></i></button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-body text-center">
                <div class="asset-photo">
                    @if($asset->photo_path)
                        <img src="{{ asset('storage/'.$asset->photo_path) }}" alt="{{ $asset->name }}">
                    @else
                        <i class="ti ti-package"></i>
                    @endif
                </div>
                <div class="h3 mt-3 mb-1 font-monospace">{{ $asset->asset_tag }}</div>
                <span class="badge bg-{{ $asset->status?->color ?? 'secondary' }}-lt">{{ $asset->status?->name ?? '—' }}</span>
                <div class="mt-3 d-flex justify-content-center" id="assetQr" data-value="{{ $asset->barcode ?: $asset->asset_tag }}"></div>
                <div class="mt-2"><svg id="assetBarcode" class="barcode-preview"></svg></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Ringkasan Valuasi & TCO</h3></div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Harga Perolehan</span>
                    <strong>{{ business_money($asset->purchase_cost) }}</strong>
                </div>
                @if(feature_enabled('depreciation', true))
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Akum. Penyusutan</span>
                        <span class="text-danger">-{{ business_money($accumulatedDep) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Nilai Buku Saat Ini</span>
                        <strong class="text-success">{{ business_money($bookValue) }}</strong>
                    </div>
                @endif
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Total Maintenance</span>
                    <span>{{ business_money($maintenanceTotal) }}</span>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-semibold">TCO (Total Biaya)</span>
                    <strong class="text-primary">{{ business_money($tco) }}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span class="text-secondary">Status Garansi</span>
                    <span class="badge bg-{{ $warrantyStatus['color'] }}-lt">{{ $warrantyStatus['label'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                    <li class="nav-item"><a href="#tab-overview" class="nav-link active" data-bs-toggle="tab"><i class="ti ti-info-circle me-1"></i>Ringkasan</a></li>
                    <li class="nav-item"><a href="#tab-specs" class="nav-link" data-bs-toggle="tab"><i class="ti ti-list-details me-1"></i>Spesifikasi Custom</a></li>
                    <li class="nav-item"><a href="#tab-financial" class="nav-link" data-bs-toggle="tab"><i class="ti ti-coins me-1"></i>Finansial & Depresiasi</a></li>
                    <li class="nav-item"><a href="#tab-docs" class="nav-link" data-bs-toggle="tab"><i class="ti ti-paperclip me-1"></i>Dokumen & BAST</a></li>
                    <li class="nav-item"><a href="#tab-history" class="nav-link" data-bs-toggle="tab"><i class="ti ti-timeline me-1"></i>Timeline Riwayat</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    {{-- TAB 1: RINGKASAN --}}
                    <div class="tab-pane active show" id="tab-overview">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="subheader mb-2">Identitas Perangkat</div>
                                <dl class="row">
                                    <dt class="col-5 text-secondary">Kode Aset</dt><dd class="col-7 fw-medium font-monospace">{{ $asset->asset_tag }}</dd>
                                    <dt class="col-5 text-secondary">Serial Number</dt><dd class="col-7">{{ $asset->serial_number ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Barcode / QR</dt><dd class="col-7">{{ $asset->barcode ?? $asset->asset_tag }}</dd>
                                    <dt class="col-5 text-secondary">Kategori</dt><dd class="col-7">{{ $asset->category?->name ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Merk / Model</dt><dd class="col-7">{{ implode(' · ', array_filter([$asset->brand?->name, $asset->assetModel?->name])) ?: '—' }}</dd>
                                    <dt class="col-5 text-secondary">Status</dt><dd class="col-7"><span class="badge bg-{{ $asset->status?->color ?? 'secondary' }}-lt">{{ $asset->status?->name ?? '—' }}</span></dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <div class="subheader mb-2">Lokasi & Pemegang Aktif</div>
                                <dl class="row">
                                    <dt class="col-5 text-secondary">Cabang</dt><dd class="col-7">{{ $asset->branch?->name ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Gedung / Area</dt><dd class="col-7">{{ $asset->room?->building?->name ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Ruangan</dt><dd class="col-7">{{ $asset->room?->name ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Departemen</dt><dd class="col-7">{{ $asset->department?->name ?? '—' }}</dd>
                                    <dt class="col-5 text-secondary">Pemegang Aktif</dt><dd class="col-7 fw-semibold">{{ $asset->employee?->name ?? 'Belum ditugaskan' }}</dd>
                                    <dt class="col-5 text-secondary">Vendor / Supplier</dt><dd class="col-7">{{ $asset->vendor?->name ?? '—' }}</dd>
                                </dl>
                            </div>
                            <div class="col-12">
                                <div class="subheader mb-1">Catatan</div>
                                <p class="mb-0 text-secondary">{{ $asset->notes ?: 'Tidak ada catatan tambahan.' }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: SPESIFIKASI CUSTOM --}}
                    <div class="tab-pane" id="tab-specs">
                        <div class="row g-3">
                            @forelse($asset->category?->fields ?? [] as $field)
                                @php($val = ($asset->specifications ?? [])[$field->key] ?? null)
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="text-secondary small">{{ $field->name }}</div>
                                        <div class="fw-semibold mt-1">
                                            @if($field->type === 'checkbox')
                                                <span class="badge bg-{{ ($val == '1' || $val === true) ? 'success' : 'secondary' }}-lt">{{ ($val == '1' || $val === true) ? 'Ya' : 'Tidak' }}</span>
                                            @elseif($field->type === 'file' && $val)
                                                <a href="{{ asset('storage/'.$val) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="ti ti-download me-1"></i>Buka File Lampiran</a>
                                            @elseif($field->type === 'date' && $val)
                                                {{ format_app_date($val) }}
                                            @else
                                                {{ filled($val) ? (is_array($val) ? implode(', ', $val) : $val) : '—' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-secondary">Kategori ini belum memiliki dynamic custom fields. Tambahkan dari Admin Control Center.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- TAB 3: FINANSIAL & DEPRESIASI --}}
                    <div class="tab-pane" id="tab-financial">
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered">
                                <tbody>
                                    <tr>
                                        <th style="width:22%;">Vendor</th><td>{{ $asset->vendor?->name ?? '—' }}</td>
                                        <th style="width:22%;">No. Invoice / PO</th><td>{{ $asset->invoice_number ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Tanggal Pembelian</th><td>{{ format_app_date($asset->purchase_date) }}</td>
                                        <th>Harga Perolehan</th><td class="fw-semibold">{{ business_money($asset->purchase_cost) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Masa Garansi</th>
                                        <td>{{ format_app_date($asset->warranty_until) }} <span class="badge bg-{{ $warrantyStatus['color'] }}-lt ms-1">{{ $warrantyStatus['label'] }}</span></td>
                                        <th>Metode Penyusutan</th>
                                        <td>{{ str($depreciationRule['method'])->replace('_', ' ')->title() }} ({{ $depreciationRule['useful_life_months'] }} bln · Residu {{ business_money($depreciationRule['salvage_value']) }})</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        @if(feature_enabled('depreciation', true) && count($depreciationSchedule) > 0)
                            <h4 class="mb-2">Tabel Proyeksi Penyusutan & Nilai Buku</h4>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr><th>Tahun</th><th>Periode</th><th class="text-end">Nilai Awal</th><th class="text-end">Beban Susut</th><th class="text-end">Akumulasi</th><th class="text-end">Nilai Buku Akhir</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($depreciationSchedule as $row)
                                            <tr class="{{ $row['is_current'] ? 'table-primary' : '' }}">
                                                <td>Tahun {{ $row['year_no'] }}</td>
                                                <td>{{ $row['period_label'] }}</td>
                                                <td class="text-end">{{ business_money($row['opening_value']) }}</td>
                                                <td class="text-end text-danger">{{ business_money($row['depreciation']) }}</td>
                                                <td class="text-end">{{ business_money($row['accumulated']) }}</td>
                                                <td class="text-end fw-semibold">{{ business_money($row['closing_value']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <h4 class="mb-2">Riwayat Maintenance & Biaya Servis (TCO)</h4>
                        @forelse($asset->maintenanceTickets as $ticket)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <span class="fw-semibold">{{ $ticket->number }}</span> · {{ $ticket->title }}
                                    <span class="badge bg-secondary-lt ms-1">{{ $ticket->status }}</span>
                                    <div class="text-secondary small">{{ $ticket->vendor?->name ?? 'Internal' }} · {{ format_app_date($ticket->scheduled_at) }}</div>
                                </div>
                                <strong>{{ business_money($ticket->cost) }}</strong>
                            </div>
                        @empty
                            <div class="text-secondary small">Belum ada riwayat tiket maintenance.</div>
                        @endforelse
                    </div>

                    {{-- TAB 4: DOKUMEN & BAST --}}
                    <div class="tab-pane" id="tab-docs">
                        @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.edit'))
                            <form method="post" action="{{ route('assets.attachments.store', $asset) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-4 p-3 rounded bg-body-tertiary">
                                @csrf
                                <div class="col-md-5">
                                    <label class="form-label small">Label Dokumen</label>
                                    <input name="label" class="form-control form-control-sm" placeholder="Contoh: Invoice Pembelian / Kartu Garansi">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small required">File Lampiran</label>
                                    <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-primary w-100" type="submit"><i class="ti ti-upload me-1"></i>Unggah</button>
                                </div>
                            </form>
                        @endif

                        <h4 class="mb-2">Lampiran Dokumen Aset ({{ $asset->attachments->count() }})</h4>
                        <div class="list-group list-group-flush mb-4">
                            @forelse($asset->attachments as $attachment)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <a href="{{ asset('storage/'.$attachment->path) }}" target="_blank" class="fw-medium">
                                        <i class="ti ti-file-description me-1"></i>{{ $attachment->label }}
                                    </a>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="text-secondary small">{{ format_app_date($attachment->created_at) }}</span>
                                        @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.edit'))
                                            <form method="post" action="{{ route('assets.attachments.destroy', [$asset, $attachment]) }}" onsubmit="return confirm('Hapus lampiran ini?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-ghost-danger" type="submit"><i class="ti ti-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-secondary small">Belum ada dokumen terunggah.</div>
                            @endforelse
                        </div>

                        <h4 class="mb-2">Arsip BAST Serah Terima ({{ $asset->handovers->count() }})</h4>
                        <div class="list-group list-group-flush">
                            @forelse($asset->handovers as $h)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <strong>{{ $h->number }}</strong> · {{ $h->type === 'checkout' ? 'Check-Out' : 'Check-In' }}
                                        <span class="text-secondary small">({{ $h->employee?->name ?? '—' }} · {{ format_app_date($h->created_at) }})</span>
                                    </div>
                                    <a href="{{ route('handovers.pdf', $h) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-file-type-pdf me-1"></i>BAST PDF</a>
                                </div>
                            @empty
                                <div class="text-secondary small">Belum ada arsip BAST.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- TAB 5: TIMELINE RIWAYAT --}}
                    <div class="tab-pane" id="tab-history">
                        <div class="timeline">
                            @forelse($asset->events as $event)
                                <div class="timeline-item">
                                    <div class="timeline-point bg-primary"></div>
                                    <div class="timeline-content">
                                        <div class="fw-semibold">{{ $event->summary }}</div>
                                        <div class="text-secondary small">{{ $event->user?->name ?? 'System' }} · {{ format_app_date($event->created_at, true) }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-secondary small">Belum ada riwayat aktivitas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.12.1/dist/JsBarcode.all.min.js"></script>
<script>
(() => {
    const qrEl = document.getElementById('assetQr');
    const code = qrEl.dataset.value;
    new QRCode(qrEl, { text: code, width: 132, height: 132, colorDark: '#182433', colorLight: '#ffffff' });
    JsBarcode('#assetBarcode', code, { format: 'CODE128', height: 34, margin: 0, fontSize: 11 });
})();
</script>
@endpush
