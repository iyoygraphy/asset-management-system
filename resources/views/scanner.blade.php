@extends('layouts.app')
@section('title', __('app.nav.scanner'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Quick Asset Lookup</div>
            <h2 class="page-title">{{ __('app.nav.scanner') }}</h2>
        </div>
        <div class="col-auto">
            <span class="badge bg-green-lt"><i class="ti ti-camera me-1"></i>Camera + USB / Bluetooth Scanner</span>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-camera me-1"></i>Kamera Perangkat (html5-qrcode)</h3></div>
            <div class="card-body">
                <div id="qrReader" class="scanner-frame"></div>
                <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
                    <button class="btn btn-primary" id="startCamera" type="button"><i class="ti ti-player-play me-1"></i>Mulai Kamera</button>
                    <button class="btn btn-outline-secondary" id="stopCamera" type="button" disabled><i class="ti ti-player-stop me-1"></i>Hentikan Kamera</button>
                    <span id="scanFeedback" class="text-secondary small"></span>
                </div>
                <div class="text-secondary small mt-2">Browser memerlukan izin kamera serta koneksi HTTPS (atau localhost).</div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-barcode me-1"></i>Scanner Fisik / Input Manual</h3></div>
            <div class="card-body">
                <label class="form-label">Scan QR/Barcode atau ketik Asset Tag / Serial Number</label>
                <div class="input-group">
                    <input id="scanCode" class="form-control form-control-lg font-monospace" placeholder="AST-JKT-IT-2026-0001" autocomplete="off" autofocus>
                    <button class="btn btn-primary" id="lookupBtn" type="button">Cari</button>
                </div>
                <div id="scanResult" class="mt-4"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>window.assetScannerConfig = { lookup: @json(route('scanner.lookup')) };</script>
<script src="{{ asset('js/scanner.js') }}"></script>
@endpush
