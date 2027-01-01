<?php

namespace App\Http\Controllers;

use App\Exports\AssetsExport;
use App\Exports\GenericReportExport;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetStatus;
use App\Models\AssetTransfer;
use App\Models\AuditSession;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Handover;
use App\Models\MaintenanceTicket;
use App\Services\AlertService;
use App\Services\AssetScopeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, AlertService $alertService)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.view'), 403);

        $tab = $request->query('tab', 'valuation');
        if (! in_array($tab, ['valuation', 'distribution', 'operations', 'audit_alerts'], true)) {
            $tab = 'valuation';
        }

        $assets = $this->filteredAssets($request)->get();
        $totalPurchase = round((float) $assets->sum('purchase_cost'), 2);
        $totalBook = round((float) $assets->sum(fn (Asset $a) => $a->bookValue()), 2);
        $totalDepreciation = max(0, round($totalPurchase - $totalBook, 2));
        $totalMaintenance = round((float) $assets->sum(fn (Asset $a) => $a->totalMaintenanceCost()), 2);

        // Distribution summary by Branch & Department
        $distributionByBranch = $assets->groupBy(fn (Asset $a) => $a->branch?->name ?? 'Tanpa Cabang')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'purchase_cost' => round((float) $group->sum('purchase_cost'), 2),
                'book_value' => round((float) $group->sum(fn (Asset $a) => $a->bookValue()), 2),
            ])->values();

        $distributionByDept = $assets->groupBy(fn (Asset $a) => $a->department?->name ?? 'Tanpa Departemen')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'purchase_cost' => round((float) $group->sum('purchase_cost'), 2),
                'book_value' => round((float) $group->sum(fn (Asset $a) => $a->bookValue()), 2),
            ])->values();

        // Operations & TCO
        $handovers = Handover::with(['employee', 'assets'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest()->limit(150)->get();

        $transfers = AssetTransfer::with(['source', 'destination', 'assets'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest()->limit(150)->get();

        $maintenanceTickets = MaintenanceTicket::with(['asset.branch', 'vendor'])
            ->whereHas('asset', fn ($q) => app(AssetScopeService::class)->apply($q))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest()->limit(200)->get();

        // Audits & Expiring alerts
        $auditSessions = AuditSession::with(['branch', 'results'])->latest()->limit(50)->get();
        $alerts = $alertService->collect(auth()->user(), false);

        return view('reports.index', [
            'tab' => $tab,
            'assets' => $assets,
            'totalPurchase' => $totalPurchase,
            'totalBook' => $totalBook,
            'totalDepreciation' => $totalDepreciation,
            'totalMaintenance' => $totalMaintenance,
            'distributionByBranch' => $distributionByBranch,
            'distributionByDept' => $distributionByDept,
            'handovers' => $handovers,
            'transfers' => $transfers,
            'maintenanceTickets' => $maintenanceTickets,
            'auditSessions' => $auditSessions,
            'alerts' => $alerts,
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'categories' => AssetCategory::orderBy('name')->get(),
            'statuses' => AssetStatus::orderBy('sort_order')->get(),
        ]);
    }

    public function excel(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.export'), 403);

        return Excel::download(
            new AssetsExport(auth()->user(), $request->only(['branch_id', 'department_id', 'category_id', 'status_id'])),
            'asset-valuation-'.now()->format('Ymd').'.xlsx'
        );
    }

    public function pdf(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.export'), 403);
        $assets = $this->filteredAssets($request)->get();

        return Pdf::loadView('reports.asset-pdf', [
            'title' => 'Laporan Daftar Aset & Valuasi Nilai Buku',
            'assets' => $assets,
            'business' => business_profile(),
        ])->setPaper('a4', 'landscape')->download('asset-valuation-'.now()->format('Ymd').'.pdf');
    }

    public function exportExcelByType(Request $request, string $type, AlertService $alertService)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.export'), 403);

        if ($type === 'valuation') {
            return $this->excel($request);
        }

        if ($type === 'distribution') {
            $assets = $this->filteredAssets($request)->get();
            $headings = ['Asset Tag', 'Nama Aset', 'Kategori', 'Cabang', 'Departemen', 'Ruangan', 'Pemegang (Karyawan)', 'No. Karyawan', 'Status', 'Nilai Buku'];
            $rows = $assets->map(fn (Asset $a) => [
                $a->asset_tag, $a->name, $a->category?->name, $a->branch?->name, $a->department?->name,
                $a->room?->name, $a->employee?->name ?? 'Belum Ditugaskan', $a->employee?->employee_no,
                $a->status?->name, $a->bookValue(),
            ])->all();

            return Excel::download(new GenericReportExport($headings, $rows), 'asset-distribution-'.now()->format('Ymd').'.xlsx');
        }

        if ($type === 'operations') {
            $assets = $this->filteredAssets($request)->with('maintenanceTickets')->get();
            $headings = ['Asset Tag', 'Nama Aset', 'Kategori', 'Cabang', 'Harga Perolehan', 'Total Biaya Maintenance', 'Total Cost of Ownership (TCO)', 'Nilai Buku'];
            $rows = $assets->map(fn (Asset $a) => [
                $a->asset_tag, $a->name, $a->category?->name, $a->branch?->name,
                (float) $a->purchase_cost, $a->totalMaintenanceCost(), $a->totalCostOfOwnership(), $a->bookValue(),
            ])->all();

            return Excel::download(new GenericReportExport($headings, $rows), 'asset-tco-maintenance-'.now()->format('Ymd').'.xlsx');
        }

        if ($type === 'audit_alerts') {
            $alerts = $alertService->collect(auth()->user(), false);
            $headings = ['Tipe Pengingat', 'Judul / Aset', 'Detail', 'Tanggal Jatuh Tempo', 'Sisa Hari'];
            $rows = $alerts->map(fn ($al) => [
                $al['type_label'], $al['title'], $al['subtitle'], format_app_date($al['due_date']), $al['days_left'],
            ])->all();

            return Excel::download(new GenericReportExport($headings, $rows), 'asset-expiring-alerts-'.now()->format('Ymd').'.xlsx');
        }

        abort(404);
    }

    public function exportPdfByType(Request $request, string $type, AlertService $alertService)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.export'), 403);

        if ($type === 'valuation') {
            return $this->pdf($request);
        }

        if ($type === 'distribution') {
            $assets = $this->filteredAssets($request)->get();

            return Pdf::loadView('reports.distribution-pdf', [
                'assets' => $assets,
                'business' => business_profile(),
            ])->setPaper('a4', 'landscape')->download('asset-distribution-'.now()->format('Ymd').'.pdf');
        }

        if ($type === 'operations') {
            $assets = $this->filteredAssets($request)->with('maintenanceTickets')->get();
            $tickets = MaintenanceTicket::with(['asset', 'vendor'])
                ->whereHas('asset', fn ($q) => app(AssetScopeService::class)->apply($q))
                ->latest()->limit(150)->get();

            return Pdf::loadView('reports.tco-pdf', [
                'assets' => $assets,
                'tickets' => $tickets,
                'business' => business_profile(),
            ])->setPaper('a4', 'landscape')->download('asset-tco-maintenance-'.now()->format('Ymd').'.pdf');
        }

        if ($type === 'audit_alerts') {
            $auditSessions = AuditSession::with(['branch', 'results'])->latest()->limit(30)->get();
            $alerts = $alertService->collect(auth()->user(), false);

            return Pdf::loadView('reports.audit-alerts-pdf', [
                'auditSessions' => $auditSessions,
                'alerts' => $alerts,
                'business' => business_profile(),
            ])->setPaper('a4', 'landscape')->download('asset-audit-alerts-'.now()->format('Ymd').'.pdf');
        }

        abort(404);
    }

    public function backup(): StreamedResponse
    {
        abort_unless(auth()->user()->hasRole('Super Admin'), 403);

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        return response()->streamDownload(function () use ($connection, $pdo, $driver) {
            echo "-- Company Asset Management Database Backup\n";
            echo '-- Generated: '.now()->toIso8601String()."\n";
            echo "-- Driver: {$driver}\n";
            if ($driver === 'mysql' || $driver === 'mariadb') {
                echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
            }

            foreach (Schema::getTableListing() as $table) {
                $table = is_string($table) ? $table : ($table->name ?? '');
                $table = str_contains($table, '.') ? explode('.', $table)[1] : $table;
                if (! preg_match('/^[A-Za-z0-9_]+$/', $table) || str_starts_with($table, 'sqlite_')) {
                    continue;
                }

                if ($driver === 'mysql' || $driver === 'mariadb') {
                    $definition = (array) $connection->selectOne('SHOW CREATE TABLE `'.$table.'`');
                    $createSql = $definition[array_key_last($definition)] ?? null;
                    if (is_string($createSql)) {
                        echo "DROP TABLE IF EXISTS `{$table}`;\n";
                        echo $createSql.";\n";
                    }
                } else {
                    $row = $connection->selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                    if ($row && ! empty($row->sql)) {
                        echo $row->sql.";\n";
                    }
                }

                $connection->table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($pdo, $table) {
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $value) {
                            if ($value === null) {
                                $values[] = 'NULL';
                            } elseif (is_bool($value)) {
                                $values[] = $value ? '1' : '0';
                            } elseif (is_int($value) || is_float($value)) {
                                $values[] = (string) $value;
                            } else {
                                $values[] = $pdo->quote((string) $value);
                            }
                        }
                        echo 'INSERT INTO `'.$table.'` VALUES ('.implode(',', $values).");\n";
                    }
                });
                echo "\n";
            }

            if ($driver === 'mysql' || $driver === 'mariadb') {
                echo "SET FOREIGN_KEY_CHECKS=1;\n";
            }
        }, 'asset-management-backup-'.now()->format('Ymd-His').'.sql', ['Content-Type' => 'application/sql']);
    }

    private function filteredAssets(Request $request)
    {
        $query = app(AssetScopeService::class)->apply(
            Asset::with(['category', 'status', 'branch', 'department', 'room', 'employee', 'maintenanceTickets'])
        );

        foreach (['branch_id', 'department_id', 'category_id', 'status_id'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->integer($field));
            }
        }

        return $query->orderBy('asset_tag');
    }
}
