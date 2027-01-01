<?php

namespace App\Http\Controllers;

use App\Exports\AssetTemplateExport;
use App\Imports\AssetsImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function import(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.create'), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480']]);

        $import = new AssetsImport();
        Excel::import($import, $request->file('file'));

        $message = $import->created.' aset berhasil diimpor.';
        if (count($import->errors) > 0) {
            $message .= ' Terdapat '.count($import->errors).' baris gagal validasi.';
        }

        return back()->with('success', $message)->with('import_errors', $import->errors);
    }

    public function template()
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.export') || auth()->user()->can('assets.create'), 403);

        return response(
            "asset_tag,name,serial_number,barcode,category_code,status_key,branch_code,employee_no,invoice_number,purchase_date,purchase_cost,warranty_until\n".
            ",Contoh Laptop ThinkPad,SN-DEMO-001,,IT,available,JKT,EMP-001,INV-2026-001,2026-01-15,15500000,2028-01-15\n",
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="asset-import-template.csv"',
            ]
        );
    }

    public function templateExcel()
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.export') || auth()->user()->can('assets.create'), 403);

        return Excel::download(new AssetTemplateExport(), 'asset-import-template.xlsx');
    }
}
