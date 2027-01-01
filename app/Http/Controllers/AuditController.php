<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetEvent;
use App\Models\AuditResult;
use App\Models\AuditSession;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Room;
use App\Services\AssetScopeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(feature_enabled('audits', true), 403, __('app.messages.module_disabled'));
    }

    public function index()
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.view'), 403);

        $sessions = AuditSession::with(['branch', 'department', 'room', 'category'])->withCount('results');
        if (! auth()->user()->hasRole('Super Admin')) {
            if (auth()->user()->branch_id) {
                $sessions->where('branch_id', auth()->user()->branch_id);
            }
            if (auth()->user()->room_id) {
                $sessions->where('room_id', auth()->user()->room_id);
            }
        }

        $branches = Branch::where('is_active', true);
        if (auth()->user()->branch_id && ! auth()->user()->hasRole('Super Admin')) {
            $branches->whereKey(auth()->user()->branch_id);
        }

        return view('operations.audits', [
            'sessions' => $sessions->latest()->limit(150)->get(),
            'branches' => $branches->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::with('branch')->orderBy('name')->get(),
            'categories' => AssetCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'category_id' => ['nullable', 'exists:asset_categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = auth()->user();
        if (! $user->hasRole('Super Admin')) {
            if ($user->branch_id) {
                if (! empty($data['branch_id']) && (int) $data['branch_id'] !== (int) $user->branch_id) {
                    abort(403);
                }
                $data['branch_id'] = $user->branch_id;
            }
            if ($user->room_id) {
                if (! empty($data['room_id']) && (int) $data['room_id'] !== (int) $user->room_id) {
                    abort(403);
                }
                $data['room_id'] = $user->room_id;
            }
            $ids = $user->assetCategoryScopes()->pluck('asset_categories.id');
            if ($ids->isNotEmpty() && ! $ids->contains((int) ($data['category_id'] ?? 0))) {
                abort(403);
            }
        }

        $session = AuditSession::create([
            'number' => 'AUD-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
            'name' => $data['name'],
            'branch_id' => $data['branch_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'room_id' => $data['room_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'starts_at' => $data['starts_at'] ?? now(),
            'ends_at' => $data['ends_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('audits.show', $session)->with('success', 'Sesi audit '.$session->number.' berhasil dibuat. Mulai scan QR/Barcode aset.');
    }

    public function show(AuditSession $audit)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.view'), 403);
        $this->authorizeAuditScope($audit);

        return view('operations.audit-show', $this->buildAuditViewData($audit));
    }

    public function scan(Request $request, AuditSession $audit)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.create'), 403);
        $this->authorizeAuditScope($audit);

        if ($audit->status !== 'in_progress') {
            return response()->json(['message' => 'Sesi audit ini sudah ditutup.'], 409);
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
            'result' => ['required', 'in:verified,damaged,misplaced,missing'],
            'observed_location' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $code = trim($data['code']);
        $asset = Asset::where('asset_tag', $code)
            ->orWhere('barcode', $code)
            ->orWhere('serial_number', $code)
            ->first();

        if (! $asset) {
            return response()->json(['message' => 'Aset tidak ditemukan untuk kode: '.$code], 404);
        }

        abort_unless(app(AssetScopeService::class)->allows($asset), 403, 'Aset berada di luar lingkup akses Anda.');

        $photo = $request->file('photo')?->store('audit-evidence', 'public');
        $existing = AuditResult::where('audit_session_id', $audit->id)->where('asset_id', $asset->id)->first();

        AuditResult::updateOrCreate(
            ['audit_session_id' => $audit->id, 'asset_id' => $asset->id],
            [
                'result' => $data['result'],
                'observed_location' => $data['observed_location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'photo_path' => $photo ?: $existing?->photo_path,
                'checked_by' => auth()->id(),
            ]
        );

        AssetEvent::create([
            'asset_id' => $asset->id,
            'user_id' => auth()->id(),
            'event_type' => 'audit',
            'summary' => 'Audit '.$audit->number.': status fisik '.strtoupper($data['result']),
            'payload' => ['audit' => $audit->number, 'result' => $data['result']],
        ]);

        $summary = $this->buildAuditViewData($audit);

        return response()->json([
            'ok' => true,
            'asset' => $asset->asset_tag.' · '.$asset->name,
            'result' => $data['result'],
            'percent' => $summary['percent'],
            'scanned' => $summary['scannedCount'],
            'expected' => $summary['expectedCount'],
        ]);
    }

    public function markUnscannedMissing(AuditSession $audit)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.edit'), 403);
        $this->authorizeAuditScope($audit);
        abort_unless($audit->status === 'in_progress', 409);

        $data = $this->buildAuditViewData($audit);
        $marked = 0;

        foreach ($data['unscannedAssets'] as $asset) {
            AuditResult::firstOrCreate(
                ['audit_session_id' => $audit->id, 'asset_id' => $asset->id],
                [
                    'result' => 'missing',
                    'notes' => 'Ditandai hilang otomatis karena tidak ditemukan selama sesi audit.',
                    'checked_by' => auth()->id(),
                ]
            );
            AssetEvent::create([
                'asset_id' => $asset->id,
                'user_id' => auth()->id(),
                'event_type' => 'audit',
                'summary' => 'Audit '.$audit->number.': ditandai HILANG (unscanned)',
            ]);
            $marked++;
        }

        return redirect()->route('audits.show', $audit)->with('success', $marked.' aset yang belum terpindai ditandai sebagai Hilang (Missing).');
    }

    public function close(AuditSession $audit)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.edit'), 403);
        $this->authorizeAuditScope($audit);

        $audit->update(['status' => 'completed', 'ends_at' => now()]);

        return redirect()->route('audits.show', $audit)->with('success', 'Sesi audit '.$audit->number.' telah ditutup.');
    }

    public function pdf(AuditSession $audit)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('audits.view') || auth()->user()->can('audits.export'), 403);
        $this->authorizeAuditScope($audit);

        $data = $this->buildAuditViewData($audit);
        $data['business'] = business_profile();

        return Pdf::loadView('operations.audit-pdf', $data)->setPaper('a4', 'landscape')->download($audit->number.'-report.pdf');
    }

    private function buildAuditViewData(AuditSession $audit): array
    {
        $audit->load(['results.asset.branch', 'results.asset.room', 'results.asset.category', 'results.checker', 'branch', 'department', 'room', 'category', 'creator']);

        $base = app(AssetScopeService::class)->apply(
            Asset::query()->with(['category', 'branch', 'room', 'employee', 'status'])
                ->whereHas('status', fn ($q) => $q->where('is_terminal', false))
        );
        foreach (['branch_id', 'department_id', 'room_id', 'category_id'] as $field) {
            if ($audit->$field) {
                $base->where($field, $audit->$field);
            }
        }

        $expectedAssets = $base->orderBy('asset_tag')->get();
        $scannedIds = $audit->results->pluck('asset_id')->all();
        $unscannedAssets = $expectedAssets->whereNotIn('id', $scannedIds)->values();

        $expectedCount = $expectedAssets->count();
        $scannedCount = $audit->results->count();
        $verifiedResults = $audit->results->where('result', 'verified')->values();
        $damagedResults = $audit->results->where('result', 'damaged')->values();
        $misplacedResults = $audit->results->where('result', 'misplaced')->values();
        $missingResults = $audit->results->where('result', 'missing')->values();

        return [
            'audit' => $audit,
            'expectedCount' => $expectedCount,
            'scannedCount' => $scannedCount,
            'percent' => $expectedCount > 0 ? min(100, (int) round($scannedCount * 100 / $expectedCount)) : ($scannedCount > 0 ? 100 : 0),
            'verifiedResults' => $verifiedResults,
            'damagedResults' => $damagedResults,
            'misplacedResults' => $misplacedResults,
            'missingResults' => $missingResults,
            'unscannedAssets' => $unscannedAssets,
        ];
    }

    private function authorizeAuditScope(AuditSession $audit): void
    {
        $user = auth()->user();
        if (! $user->hasRole('Super Admin')) {
            abort_if($user->branch_id && $audit->branch_id && (int) $audit->branch_id !== (int) $user->branch_id, 403);
            abort_if($user->room_id && $audit->room_id && (int) $audit->room_id !== (int) $user->room_id, 403);
            $ids = $user->assetCategoryScopes()->pluck('asset_categories.id');
            abort_if($audit->category_id && $ids->isNotEmpty() && ! $ids->contains($audit->category_id), 403);
        }
    }
}
