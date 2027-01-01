<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #172b4d; }
        .business { border-bottom: 2px solid #206bc4; padding-bottom: 8px; margin-bottom: 12px; }
        .business-tbl { width: 100%; border-collapse: collapse; }
        .business-tbl td { border: none; padding: 0; vertical-align: middle; }
        .business img { max-height: 46px; }
        h1 { font-size: 16px; margin: 0 0 3px; }
        h2 { font-size: 12px; margin: 10px 0 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 14px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        table.data th { background: #edf2f7; }
    </style>
</head>
<body>
@php($logoPath = ! empty($business['logo_light']) ? public_path('storage/'.$business['logo_light']) : null)
<div class="business">
    <table class="business-tbl">
        <tr>
            <td><h1>{{ $business['name'] }}</h1><div>{{ $business['address'] }} · {{ $business['phone'] }}</div></td>
            <td style="text-align:right;width:170px;">@if($logoPath && file_exists($logoPath))<img src="{{ $logoPath }}" alt="Logo">@endif</td>
        </tr>
    </table>
</div>
<h2>1. Daftar Garansi, Servis, Dokumen & Audit Mendekati Jatuh Tempo ({{ $alerts->count() }})</h2>
<table class="data">
    <thead><tr><th>Tipe</th><th>Item / Aset</th><th>Detail</th><th>Jatuh Tempo</th><th>Status</th></tr></thead>
    <tbody>
        @forelse($alerts as $al)
            <tr>
                <td>{{ $al['type_label'] }}</td>
                <td>{{ $al['title'] }}</td>
                <td>{{ $al['subtitle'] }}</td>
                <td>{{ format_app_date($al['due_date']) }}</td>
                <td>{{ $al['days_left'] < 0 ? 'Lewat '.abs($al['days_left']).' hari' : 'H-'.$al['days_left'] }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="text-align:center;">Tidak ada pengingat jatuh tempo.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>2. Ringkasan Sesi Audit Fisik ({{ $auditSessions->count() }})</h2>
<table class="data">
    <thead><tr><th>Nomor</th><th>Nama Sesi</th><th>Cabang</th><th>Status</th><th>Sesuai</th><th>Rusak</th><th>Salah Lokasi</th><th>Hilang</th></tr></thead>
    <tbody>
        @forelse($auditSessions as $s)
            <tr>
                <td>{{ $s->number }}</td>
                <td>{{ $s->name }}</td>
                <td>{{ $s->branch?->name ?? 'Semua Cabang' }}</td>
                <td>{{ strtoupper($s->status) }}</td>
                <td>{{ $s->results->where('result','verified')->count() }}</td>
                <td>{{ $s->results->where('result','damaged')->count() }}</td>
                <td>{{ $s->results->where('result','misplaced')->count() }}</td>
                <td>{{ $s->results->where('result','missing')->count() }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center;">Belum ada sesi audit.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
