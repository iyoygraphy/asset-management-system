<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #172b4d; }
        h1 { font-size: 16px; margin: 0 0 3px; }
        h2 { font-size: 13px; margin: 8px 0 4px; }
        .business { border-bottom: 2px solid #206bc4; padding-bottom: 8px; margin-bottom: 12px; }
        .business-tbl { width: 100%; border-collapse: collapse; }
        .business-tbl td { border: none; padding: 0; vertical-align: middle; }
        .business img { max-height: 46px; max-width: 160px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        table.data th { background: #edf2f7; }
        .num { text-align: right; }
        footer { margin-top: 14px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
@php($logoPath = ! empty($business['logo_light']) ? public_path('storage/'.$business['logo_light']) : null)
<div class="business">
    <table class="business-tbl">
        <tr>
            <td>
                <h1>{{ $business['name'] }}</h1>
                <div>{{ implode(' · ', array_filter([$business['address'] ?? '', $business['phone'] ?? '', !empty($business['tax_id']) ? 'NPWP: '.$business['tax_id'] : ''])) }}</div>
            </td>
            <td style="text-align:right;width:170px;">
                @if($logoPath && file_exists($logoPath))<img src="{{ $logoPath }}" alt="Logo">@endif
            </td>
        </tr>
    </table>
</div>

<h2>{{ $title ?? 'Laporan Daftar Aset & Valuasi Nilai Buku' }}</h2>
<div>Dicetak: {{ format_app_date(now(), true) }} · Total Unit: {{ $assets->count() }}</div>

<table class="data">
    <thead>
        <tr>
            <th>Asset Tag</th><th>Nama Aset</th><th>Kategori</th><th>Status</th><th>Cabang</th><th>Pemegang</th>
            <th class="num">Nilai Perolehan</th><th class="num">Akum. Penyusutan</th><th class="num">Nilai Buku</th><th>Garansi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($assets as $asset)
            <tr>
                <td>{{ $asset->asset_tag }}</td>
                <td>{{ $asset->name }}</td>
                <td>{{ $asset->category?->name }}</td>
                <td>{{ $asset->status?->name }}</td>
                <td>{{ $asset->branch?->name }}</td>
                <td>{{ $asset->employee?->name ?? '—' }}</td>
                <td class="num">{{ business_money($asset->purchase_cost) }}</td>
                <td class="num">{{ business_money($asset->accumulatedDepreciation()) }}</td>
                <td class="num">{{ business_money($asset->bookValue()) }}</td>
                <td>{{ format_app_date($asset->warranty_until) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="6">TOTAL</th>
            <th class="num">{{ business_money($assets->sum('purchase_cost')) }}</th>
            <th class="num">{{ business_money($assets->sum(fn($a) => $a->accumulatedDepreciation())) }}</th>
            <th class="num">{{ business_money($assets->sum(fn($a) => $a->bookValue())) }}</th>
            <th></th>
        </tr>
    </tfoot>
</table>
<footer>{{ $business['footer'] }} · {{ $business['name'] }}</footer>
</body>
</html>
