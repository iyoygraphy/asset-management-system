<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; color: #1e293b; line-height: 1.5; }
        .box { max-width: 680px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; }
        h2 { margin-top: 0; color: #206bc4; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e2e8f0; padding: 8px; text-align: left; }
        th { background: #f8fafc; }
    </style>
</head>
<body>
<div class="box">
    <h2>{{ $business['name'] }} — Pengingat Otomatis Aset</h2>
    <p>Berikut daftar pengingat garansi, jadwal maintenance, dokumen/kalibrasi, dan jadwal audit yang mendekati jatuh tempo:</p>
    <table>
        <thead>
            <tr>
                <th>Tipe</th>
                <th>Item</th>
                <th>Jatuh Tempo</th>
                <th>Sisa Hari</th>
            </tr>
        </thead>
        <tbody>
            @foreach($alerts as $alert)
                <tr>
                    <td>{{ $alert['type_label'] }}</td>
                    <td><strong>{{ $alert['title'] }}</strong><br><small>{{ $alert['subtitle'] }}</small></td>
                    <td>{{ format_app_date($alert['due_date']) }}</td>
                    <td>{{ $alert['days_left'] < 0 ? 'Lewat '.abs($alert['days_left']).' hari' : 'H-'.$alert['days_left'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top:18px;color:#64748b;font-size:12px;">{{ $business['footer'] }} · Email otomatis dari sistem.</p>
</div>
</body>
</html>
