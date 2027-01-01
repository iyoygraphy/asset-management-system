@extends('layouts.app')
@section('title', __('app.nav.disposals'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">End-of-Life Asset Workflow</div>
            <h2 class="page-title">{{ __('app.nav.disposals') }}</h2>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-archive me-1"></i>Ajukan Penghapusan Aset</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('disposals.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Pilih Aset</label>
                        <select class="form-select select2-remote" name="asset_id" data-lookup="assets" data-filter="non_terminal" data-placeholder="Cari aset..." required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Alasan Penghapusan</label>
                        <select name="reason" class="form-select">
                            <option value="Rusak total">Rusak Total (Beyond Repair)</option>
                            <option value="Hilang">Hilang</option>
                            <option value="Dijual / lelang">Dijual / Lelang</option>
                            <option value="Donasi / hibah">Donasi / Hibah</option>
                            <option value="Usang / end-of-life">Usang / End-of-Life</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Nilai Jual / Sisa</label>
                            <input name="sale_value" type="number" min="0" step="100" value="0" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tanggal Disposal</label>
                            <input name="disposed_at" type="date" value="{{ now()->toDateString() }}" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan / Kronologi</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lampiran Berita Acara / Foto</label>
                        <input type="file" name="document" class="form-control" accept=".pdf,image/*">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Kirim Pengajuan Disposal</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Riwayat Penghapusan Aset</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table js-datatable">
                        <thead>
                            <tr><th>Nomor</th><th>Aset</th><th>Alasan</th><th>Nilai Sisa</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($disposals as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->number }}</div>
                                        <div class="text-secondary small">{{ format_app_date($item->disposed_at ?? $item->created_at) }}</div>
                                    </td>
                                    <td>
                                        <a href="{{ route('assets.show', $item->asset) }}" class="fw-medium">{{ $item->asset?->asset_tag }}</a>
                                        <div class="text-secondary small">{{ $item->asset?->name }}</div>
                                    </td>
                                    <td>{{ $item->reason }}</td>
                                    <td>{{ business_money($item->sale_value) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $item->status === 'approved' ? 'success' : ($item->status === 'rejected' ? 'danger' : 'warning') }}-lt">{{ ucfirst($item->status) }}</span>
                                    </td>
                                    <td class="text-nowrap">
                                        @if($item->status === 'pending' && (auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.approve')))
                                            <form method="post" action="{{ route('disposals.approve', $item) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success" title="Setujui & Kunci Aset"><i class="ti ti-check"></i></button></form>
                                            <form method="post" action="{{ route('disposals.reject', $item) }}" class="d-inline" onsubmit="return confirm('Tolak pengajuan disposal ini?')">@csrf<button class="btn btn-sm btn-outline-danger" title="Tolak"><i class="ti ti-x"></i></button></form>
                                        @endif
                                        @if($item->document_path)
                                            <a href="{{ asset('storage/'.$item->document_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Lampiran"><i class="ti ti-paperclip"></i></a>
                                        @endif
                                        <a href="{{ route('disposals.pdf', $item) }}" class="btn btn-sm btn-outline-primary" title="Berita Acara PDF"><i class="ti ti-file-type-pdf"></i></a>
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
