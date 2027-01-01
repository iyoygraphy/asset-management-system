<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #182433; line-height: 1.5; }
        .header { border-bottom: 2px solid #206bc4; padding-bottom: 10px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo { max-height: 52px; max-width: 170px; }
        h1 { font-size: 18px; margin: 0 0 3px; }
        h2 { font-size: 14px; text-transform: uppercase; text-align: center; margin: 14px 0; }
        table.info { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.info th, table.info td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        table.info th { background: #eef2f7; width: 28%; }
        .sigs { width: 100%; border-collapse: collapse; margin-top: 36px; }
        .sigs td { border: 1px solid #cbd5e1; width: 50%; text-align: center; vertical-align: top; padding: 10px; height: 110px; }
        .sig-img { max-height: 58px; margin: 6px auto; display: block; }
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
                @if(!empty($business['address']))<div>{{ $business['address'] }}</div>@endif
                <div>{{ implode(' · ', array_filter([$business['phone'] ?? '', $business['email'] ?? '', !empty($business['tax_id']) ? 'NPWP: '.$business['tax_id'] : ''])) }}</div>
            </td>
            <td style="text-align:right;width:180px;">
                @if($logoPath && file_exists($logoPath))<img class="logo" src="{{ $logoPath }}" alt="Logo">@endif
            </td>
        </tr>
    </table>
</div>

<h2>Berita Acara Penghapusan / Disposal Aset</h2>
<p>Nomor Dokumen: <strong>{{ $disposal->number }}</strong> · Tanggal: {{ format_app_date($disposal->disposed_at ?? $disposal->created_at) }} · Status: <strong>{{ strtoupper($disposal->status) }}</strong></p>

<table class="info">
    <tr><th>Kode Aset</th><td>{{ $disposal->asset?->asset_tag }}</td></tr>
    <tr><th>Nama Aset</th><td>{{ $disposal->asset?->name }}</td></tr>
    <tr><th>Kategori & Cabang</th><td>{{ $disposal->asset?->category?->name ?? '—' }} · {{ $disposal->asset?->branch?->name ?? '—' }}</td></tr>
    <tr><th>Harga Perolehan / Nilai Buku</th><td>{{ business_money($disposal->asset?->purchase_cost) }} / {{ business_money($disposal->asset?->bookValue()) }}</td></tr>
    <tr><th>Alasan Penghapusan</th><td>{{ $disposal->reason }}</td></tr>
    <tr><th>Nilai Jual / Nilai Sisa</th><td>{{ business_money($disposal->sale_value) }}</td></tr>
    <tr><th>Catatan Tambahan</th><td>{{ $disposal->notes ?: '—' }}</td></tr>
</table>

<table class="sigs">
    <tr>
        <td>
            <div>Diajukan Oleh,</div>
            <div style="height:60px;"></div>
            <strong>{{ $disposal->requester?->name ?? '—' }}</strong>
        </td>
        <td>
            <div>Disetujui Oleh,</div>
            @if($stampPath && file_exists($stampPath))
                <img class="sig-img" src="{{ $stampPath }}" alt="Stempel">
            @else
                <div style="height:60px;"></div>
            @endif
            <strong>{{ $disposal->approver?->name ?? 'Menunggu Persetujuan' }}</strong>
        </td>
    </tr>
</table>
</body>
</html>
