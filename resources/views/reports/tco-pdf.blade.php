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
        h2 { font-size: 13px; margin: 8px 0 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        table.data th { background: #edf2f7; }
        .num { text-align: right; }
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
<h2>Laporan Total Cost of Ownership (TCO) & Biaya Maintenance</h2>
<div>Dicetak: {{ format_app_date(now(), true) }}</div>
<table class="data">
    <thead>
        <tr><th>Asset Tag</th><th>Nama Aset</th><th>Kategori</th><th>Cabang</th><th class="num">Harga Perolehan</th><th class="num">Total Maintenance</th><th class="num">TCO</th><th class="num">Nilai Buku</th></tr>
    </thead>
    <tbody>
        @foreach($assets as $asset)
            <tr>
                <td>{{ $asset->asset_tag }}</td>
                <td>{{ $asset->name }}</td>
                <td>{{ $asset->category?->name }}</td>
                <td>{{ $asset->branch?->name ?? '—' }}</td>
                <td class="num">{{ business_money($asset->purchase_cost) }}</td>
                <td class="num">{{ business_money($asset->totalMaintenanceCost()) }}</td>
                <td class="num"><strong>{{ business_money($asset->totalCostOfOwnership()) }}</strong></td>
                <td class="num">{{ business_money($asset->bookValue()) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
