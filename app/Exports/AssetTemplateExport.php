<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AssetTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'asset_tag', 'name', 'serial_number', 'barcode', 'category_code',
            'status_key', 'branch_code', 'employee_no', 'invoice_number',
            'purchase_date', 'purchase_cost', 'warranty_until',
        ];
    }

    public function array(): array
    {
        return [
            ['', 'Contoh Laptop ThinkPad X1', 'SN-DEMO-001', '', 'IT', 'available', 'JKT', 'EMP-001', 'INV-2026-001', '2026-01-15', 15500000, '2028-01-15'],
        ];
    }
}
