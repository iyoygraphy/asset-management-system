<?php

namespace App\Services;

use App\Models\AlertRule;
use App\Models\Asset;
use App\Models\AssetCustomField;
use App\Models\AuditSession;
use App\Models\MaintenanceTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AlertService
{
    public function __construct(private AssetScopeService $scope) {}

    public function collect(?User $user = null, bool $forEmail = false): Collection
    {
        $rulesQuery = AlertRule::where('is_active', true);
        if ($forEmail) {
            $rulesQuery->where('email_enabled', true);
        } else {
            $rulesQuery->where('dashboard_enabled', true);
        }

        $rules = $rulesQuery->get()->keyBy('event_key');
        $items = collect();

        if ($rules->has('warranty')) {
            $days = max(0, (int) $rules['warranty']->days_before);
            $assets = $this->scope->apply(
                Asset::query()
                    ->with(['branch', 'status', 'category'])
                    ->whereNotNull('warranty_until')
                    ->whereHas('status', fn ($q) => $q->where('is_terminal', false))
                    ->whereBetween('warranty_until', [now()->subDays(14)->toDateString(), now()->addDays($days)->toDateString()]),
                $user
            )->orderBy('warranty_until')->limit(50)->get();

            foreach ($assets as $asset) {
                $daysLeft = (int) now()->startOfDay()->diffInDays($asset->warranty_until->startOfDay(), false);
                $items->push([
                    'type' => 'warranty',
                    'badge' => $daysLeft < 0 ? 'danger' : 'warning',
                    'type_label' => 'Garansi',
                    'title' => $asset->name,
                    'subtitle' => $asset->asset_tag.($asset->branch ? ' · '.$asset->branch->name : ''),
                    'due_date' => $asset->warranty_until,
                    'days_left' => $daysLeft,
                    'url' => route('assets.show', $asset),
                    'asset_id' => $asset->id,
                ]);
            }
        }

        if ($rules->has('maintenance') && feature_enabled('maintenance', true)) {
            $days = max(0, (int) $rules['maintenance']->days_before);
            $tickets = MaintenanceTicket::query()
                ->with(['asset.branch', 'vendor'])
                ->whereHas('asset', fn ($q) => $this->scope->apply($q, $user))
                ->whereIn('status', ['open', 'in_progress', 'pending_approval'])
                ->whereNotNull('scheduled_at')
                ->whereBetween('scheduled_at', [now()->subDays(14)->toDateString(), now()->addDays($days)->toDateString()])
                ->orderBy('scheduled_at')
                ->limit(50)
                ->get();

            foreach ($tickets as $ticket) {
                $daysLeft = (int) now()->startOfDay()->diffInDays($ticket->scheduled_at->startOfDay(), false);
                $items->push([
                    'type' => 'maintenance',
                    'badge' => $daysLeft < 0 ? 'danger' : 'info',
                    'type_label' => 'Servis Rutin',
                    'title' => $ticket->title.' ('.$ticket->number.')',
                    'subtitle' => ($ticket->asset?->asset_tag ?? '').' · '.($ticket->asset?->name ?? ''),
                    'due_date' => $ticket->scheduled_at,
                    'days_left' => $daysLeft,
                    'url' => route('maintenance.index'),
                    'asset_id' => $ticket->asset_id,
                ]);
            }
        }

        if ($rules->has('document')) {
            $days = max(0, (int) $rules['document']->days_before);
            $dateFields = AssetCustomField::where('type', 'date')->get()->groupBy('category_id');
            if ($dateFields->isNotEmpty()) {
                $assets = $this->scope->apply(
                    Asset::query()
                        ->with(['branch', 'category'])
                        ->whereIn('category_id', $dateFields->keys())
                        ->whereNotNull('specifications')
                        ->whereHas('status', fn ($q) => $q->where('is_terminal', false)),
                    $user
                )->limit(500)->get();

                $minDate = now()->subDays(14)->startOfDay();
                $maxDate = now()->addDays($days)->endOfDay();

                foreach ($assets as $asset) {
                    $specs = $asset->specifications ?? [];
                    foreach ($dateFields->get($asset->category_id, collect()) as $field) {
                        $raw = $specs[$field->key] ?? null;
                        if (! $raw) {
                            continue;
                        }
                        try {
                            $due = Carbon::parse($raw);
                            if ($due->between($minDate, $maxDate)) {
                                $daysLeft = (int) now()->startOfDay()->diffInDays($due->startOfDay(), false);
                                $items->push([
                                    'type' => 'document',
                                    'badge' => $daysLeft < 0 ? 'danger' : 'purple',
                                    'type_label' => $field->name,
                                    'title' => $asset->name,
                                    'subtitle' => $asset->asset_tag.' · '.$field->name,
                                    'due_date' => $due,
                                    'days_left' => $daysLeft,
                                    'url' => route('assets.show', $asset),
                                    'asset_id' => $asset->id,
                                ]);
                            }
                        } catch (\Throwable) {
                            // Ignore unparseable custom dates
                        }
                    }
                }
            }
        }

        if ($rules->has('audit')) {
            $days = max(0, (int) $rules['audit']->days_before);
            $auditsQuery = AuditSession::query()
                ->with('branch')
                ->where('status', 'in_progress')
                ->whereNotNull('ends_at')
                ->whereBetween('ends_at', [now()->subDays(7)->toDateString(), now()->addDays($days)->toDateString()]);

            $resolvedUser = $user ?? auth()->user();
            if ($resolvedUser && ! $resolvedUser->hasRole('Super Admin') && $resolvedUser->branch_id) {
                $auditsQuery->where('branch_id', $resolvedUser->branch_id);
            }

            foreach ($auditsQuery->orderBy('ends_at')->limit(30)->get() as $session) {
                $due = Carbon::parse($session->ends_at);
                $daysLeft = (int) now()->startOfDay()->diffInDays($due->startOfDay(), false);
                $items->push([
                    'type' => 'audit',
                    'badge' => $daysLeft < 0 ? 'danger' : 'primary',
                    'type_label' => 'Jadwal Audit',
                    'title' => $session->name,
                    'subtitle' => $session->number.($session->branch ? ' · '.$session->branch->name : ''),
                    'due_date' => $due,
                    'days_left' => $daysLeft,
                    'url' => route('audits.show', $session),
                    'asset_id' => null,
                ]);
            }
        }

        return $items->sortBy('due_date')->values();
    }
}
