<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #182433; }
        .header { border-bottom: 2px solid #206bc4; padding-bottom: 8px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo { max-height: 48px; max-width: 160px; }
        h1 { font-size: 17px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 10px 0 6px; }
        .summary { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px; text-align: center; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        table.items th { background: #eef2f7; }
        .sig-box { margin-top: 20px; text-align: right; }
        .sig-box img { max-height: 55px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
@php
    $logoPath = ! empty($business['logo_light']) ? public_path('storage/'.$business['logo_light']) : null;
    $stampPath = ! empty($business['signature']) ? public_path('storage/'.$business['signature']) : null;
@endphp
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <h1>{{ $business['name'] }}</h1>
                <div>{{ $business['address'] }} · {{ $business['phone'] }} · {{ $business['email'] }}</div>
            </td>
            <td style="text-align:right;width:170px;">
                @if($logoPath && file_exists($logoPath))<img class="logo" src="{{ $logoPath }}" alt="Logo">@endif
            </td>
        </tr>
    </table>
</div>

<h2>Laporan Hasil Audit Fisik & Opname Aset — {{ $audit->name }} ({{ $audit->number }})</h2>
<div>
    Lingkup: {{ $audit->branch?->name ?? 'Semua Cabang' }} / {{ $audit->room?->name ?? 'Semua Ruangan' }} / {{ $audit->category?->name ?? 'Semua Kategori' }} ·
    Status: <strong>{{ strtoupper($audit->status) }}</strong> · Dicetak: {{ format_app_date(now(), true) }}
</div>

<table class="summary">
    <tr>
        <td><strong>Target Aset</strong><br>{{ $expectedCount }}</td>
        <td><strong>Terverifikasi (Sesuai)</strong><br>{{ $verifiedResults->count() }}</td>
        <td><strong>Rusak (Damaged)</strong><br>{{ $damagedResults->count() }}</td>
        <td><strong>Salah Lokasi (Misplaced)</strong><br>{{ $misplacedResults->count() }}</td>
        <td><strong>Hilang (Missing)</strong><br>{{ $missingResults->count() }}</td>
        <td><strong>Belum Discan</strong><br>{{ $unscannedAssets->count() }}</td>
        <td><strong>Progres</strong><br>{{ $percent }}%</td>
    </tr>
</table>

<h2>1. Daftar Aset Terpindai ({{ $audit->results->count() }})</h2>
<table class="items">
    <thead>
        <tr><th>Asset Tag</th><th>Nama Aset</th><th>Lokasi Tercatat</th><th>Hasil Audit</th><th>Lokasi Ditemukan</th><th>Catatan</th><th>Auditor</th></tr>
    </thead>
    <tbody>
        @forelse($audit->results as $res)
            <tr>
                <td>{{ $res->asset?->asset_tag }}</td>
                <td>{{ $res->asset?->name }}</td>
                <td>{{ implode(' · ', array_filter([$res->asset?->branch?->name, $res->asset?->room?->name])) ?: '—' }}</td>
                <td><strong>{{ strtoupper($res->result) }}</strong></td>
                <td>{{ $res->observed_location ?: '—' }}</td>
                <td>{{ $res->notes ?: '—' }}</td>
                <td>{{ $res->checker?->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center;">Belum ada aset terpindai.</td></tr>
        @endforelse
    </tbody>
</table>

@if($unscannedAssets->isNotEmpty())
    <h2>2. Daftar Aset Belum Ditemukan / Unscanned ({{ $unscannedAssets->count() }})</h2>
    <table class="items">
        <thead>
            <tr><th>Asset Tag</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi Tercatat</th><th>Pemegang</th></tr>
        </thead>
        <tbody>
            @foreach($unscannedAssets as $asset)
                <tr>
                    <td>{{ $asset->asset_tag }}</td>
                    <td>{{ $asset->name }}</td>
                    <td>{{ $asset->category?->name }}</td>
                    <td>{{ implode(' · ', array_filter([$asset->branch?->name, $asset->room?->name])) ?: '—' }}</td>
                    <td>{{ $asset->employee?->name ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<div class="sig-box">
    <div>Mengetahui / Penanggung Jawab Audit,</div>
    @if($stampPath && file_exists($stampPath))<img src="{{ $stampPath }}" alt="Stempel"><br>@else<br><br><br>@endif
    <strong>{{ $audit->creator?->name ?? 'Tim Audit Aset' }}</strong>
</div>
<div class="footer">{{ $business['footer'] }} · {{ $audit->number }}</div>
</body>
</html>
