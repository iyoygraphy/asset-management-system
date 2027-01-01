@extends('layouts.app')
@section('title', __('app.nav.audits'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Physical Inventory Verification</div>
            <h2 class="page-title">{{ __('app.nav.audits') }}</h2>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-clipboard-check me-1"></i>Buat Sesi Audit Fisik</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('audits.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Nama Sesi Audit</label>
                        <input name="name" class="form-control" placeholder="Audit Aset Kantor Pusat Semester 2" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Lingkup Cabang</label>
                        <select name="branch_id" class="form-select select2"><option value="">Semua Cabang</option>@foreach($branches as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Lingkup Departemen</label>
                        <select name="department_id" class="form-select select2"><option value="">Semua Departemen</option>@foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Lingkup Ruangan</label>
                        <select name="room_id" class="form-select select2"><option value="">Semua Ruangan</option>@foreach($rooms as $item)<option value="{{ $item->id }}">{{ $item->branch?->name }} · {{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Lingkup Kategori</label>
                        <select name="category_id" class="form-select select2"><option value="">Semua Kategori</option>@foreach($categories as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col"><label class="form-label">Mulai</label><input type="date" name="starts_at" class="form-control" value="{{ now()->toDateString() }}"></div>
                        <div class="col"><label class="form-label">Target Selesai</label><input type="date" name="ends_at" class="form-control"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Sesi</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Buat Sesi & Mulai Scan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Daftar Sesi Audit Fisik</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table js-datatable">
                        <thead>
                            <tr><th>Sesi Audit</th><th>Lingkup</th><th>Status</th><th>Scan</th><th>Periode</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($sessions as $session)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $session->name }}</div>
                                        <div class="text-secondary small font-monospace">{{ $session->number }}</div>
                                    </td>
                                    <td class="small">{{ implode(' · ', array_filter([$session->branch?->name, $session->room?->name, $session->category?->name])) ?: 'Semua Aset' }}</td>
                                    <td><span class="badge bg-{{ $session->status === 'completed' ? 'success' : 'blue' }}-lt">{{ str($session->status)->replace('_', ' ')->title() }}</span></td>
                                    <td>{{ $session->results_count }} item</td>
                                    <td class="small">{{ format_app_date($session->starts_at) }}@if($session->ends_at) – {{ format_app_date($session->ends_at) }}@endif</td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('audits.show', $session) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-qrcode me-1"></i>Buka</a>
                                        <a href="{{ route('audits.pdf', $session) }}" class="btn btn-sm btn-outline-secondary" title="Laporan PDF"><i class="ti ti-file-type-pdf"></i></a>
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
