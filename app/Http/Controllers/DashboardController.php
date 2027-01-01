<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetEvent;
use App\Models\AssetStatus;
use App\Models\AssetTransfer;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Disposal;
use App\Models\Handover;
use App\Models\MaintenanceTicket;
use App\Services\AlertService;
use App\Services\AssetScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, AssetScopeService $scope, AlertService $alertService)
    {
        $user = auth()->user();

        if ($scope->isEmployeeSelfServiceOnly($user) && feature_enabled('self_service', true)) {
            return redirect()->route('self-service.index');
        }

        $query = Asset::query()->with(['category', 'status', 'branch', 'department']);
        $scope->apply($query, $user);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        $assets = (clone $query)->get();
        $totalValue = round((float) $assets->sum('purchase_cost'), 2);
        $bookValue = round((float) $assets->sum(fn (Asset $asset) => $asset->bookValue()), 2);

        $maintenanceStatusIds = AssetStatus::where('behavior', 'maintenance')->pluck('id');
        $maintenanceCount = $maintenanceStatusIds->isNotEmpty()
            ? (clone $query)->whereIn('status_id', $maintenanceStatusIds)->count()
            : 0;

        $statusCounts = (clone $query)
            ->select('status_id', DB::raw('count(*) as total'))
            ->groupBy('status_id')
            ->with('status')
            ->get();

        $categoryCounts = (clone $query)
            ->select('category_id', DB::raw('count(*) as total'))
            ->groupBy('category_id')
            ->with('category')
            ->get();

        // Purchase Cost vs Book Value by Category
        $costVsBook = $assets
            ->groupBy(fn (Asset $a) => $a->category?->name ?? 'Lainnya')
            ->map(fn ($group, $name) => [
                'category' => $name,
                'purchase_cost' => round((float) $group->sum('purchase_cost'), 2),
                'book_value' => round((float) $group->sum(fn (Asset $a) => $a->bookValue()), 2),
            ])
            ->values();

        // Monthly Maintenance Cost Trend (driver-agnostic last 6 months)
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
        $tickets = MaintenanceTicket::query()
            ->whereHas('asset', fn ($q) => $scope->apply($q, $user))
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['cost', 'completed_at', 'created_at']);

        $trendByMonth = [];
        foreach ($months as $m) {
            $trendByMonth[$m] = 0.0;
        }
        foreach ($tickets as $t) {
            $period = ($t->completed_at ?? $t->created_at)?->format('Y-m');
            if ($period && array_key_exists($period, $trendByMonth)) {
                $trendByMonth[$period] += (float) $t->cost;
            }
        }
        $maintenanceTrend = collect($trendByMonth)->map(fn ($total, $period) => [
            'period' => $period,
            'total' => round($total, 2),
        ])->values();

        // Pending Approvals Panel
        $pendingApprovals = collect();
        if ($user->hasRole('Super Admin') || $user->can('handover.approve')) {
            Handover::with(['employee', 'assets'])
                ->where('status', 'pending')
                ->whereHas('assets', fn ($q) => $scope->apply($q, $user))
                ->latest()->limit(5)->get()
                ->each(fn (Handover $h) => $pendingApprovals->push([
                    'type' => 'Handover',
                    'badge' => 'blue',
                    'number' => $h->number,
                    'summary' => ($h->employee?->name ?? 'Penerima').' · '.$h->assets->count().' unit',
                    'date' => $h->created_at,
                    'url' => route('handovers.index', ['status' => 'pending']),
                ]));
        }
        if (feature_enabled('transfers', true) && ($user->hasRole('Super Admin') || $user->can('transfers.approve'))) {
            AssetTransfer::with(['source', 'destination'])
                ->where('status', 'pending_approval')
                ->latest()->limit(5)->get()
                ->each(fn (AssetTransfer $t) => $pendingApprovals->push([
                    'type' => 'Mutasi',
                    'badge' => 'purple',
                    'number' => $t->number,
                    'summary' => ($t->source?->name ?? '').' → '.($t->destination?->name ?? ''),
                    'date' => $t->created_at,
                    'url' => route('transfers.index', ['status' => 'pending_approval']),
                ]));
        }
        if (feature_enabled('maintenance', true) && ($user->hasRole('Super Admin') || $user->can('maintenance.approve'))) {
            MaintenanceTicket::with('asset')
                ->where('status', 'pending_approval')
                ->whereHas('asset', fn ($q) => $scope->apply($q, $user))
                ->latest()->limit(5)->get()
                ->each(fn (MaintenanceTicket $m) => $pendingApprovals->push([
                    'type' => 'Maintenance',
                    'badge' => 'warning',
                    'number' => $m->number,
                    'summary' => ($m->asset?->asset_tag ?? '').' · '.business_money($m->cost),
                    'date' => $m->created_at,
                    'url' => route('maintenance.index', ['status' => 'pending_approval']),
                ]));
        }
        if (feature_enabled('disposals', true) && ($user->hasRole('Super Admin') || $user->can('disposals.approve'))) {
            Disposal::with('asset')
                ->where('status', 'pending')
                ->whereHas('asset', fn ($q) => $scope->apply($q, $user))
                ->latest()->limit(5)->get()
                ->each(fn (Disposal $d) => $pendingApprovals->push([
                    'type' => 'Disposal',
                    'badge' => 'danger',
                    'number' => $d->number,
                    'summary' => ($d->asset?->asset_tag ?? '').' · '.$d->reason,
                    'date' => $d->created_at,
                    'url' => route('disposals.index'),
                ]));
        }

        $alerts = $alertService->collect($user, false);

        $recentEvents = AssetEvent::with(['asset', 'user'])
            ->whereHas('asset', fn ($q) => $scope->apply($q, $user))
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard', [
            'assetCount' => $assets->count(),
            'unitValue' => $totalValue,
            'bookValue' => $bookValue,
            'maintenanceCount' => $maintenanceCount,
            'alertCount' => $alerts->count(),
            'alerts' => $alerts->take(8),
            'pendingApprovals' => $pendingApprovals->sortByDesc('date')->take(8)->values(),
            'statusCounts' => $statusCounts,
            'categoryCounts' => $categoryCounts,
            'costVsBook' => $costVsBook,
            'maintenanceTrend' => $maintenanceTrend,
            'recentEvents' => $recentEvents,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'categories' => AssetCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
