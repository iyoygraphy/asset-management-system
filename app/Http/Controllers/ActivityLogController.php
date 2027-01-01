<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('reports.view'), 403);

        if ($request->ajax()) {
            $query = Activity::query()->with(['causer', 'subject']);
            if ($request->filled('causer_id')) {
                $query->where('causer_id', $request->integer('causer_id'));
            }
            if ($request->filled('log_name')) {
                $query->where('log_name', $request->string('log_name'));
            }
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->string('date_from'));
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->string('date_to'));
            }

            return DataTables::eloquent($query)
                ->editColumn('created_at', fn (Activity $act) => format_app_date($act->created_at, true))
                ->addColumn('user_name', fn (Activity $act) => $act->causer?->name ?? 'System')
                ->addColumn('subject_label', fn (Activity $act) => trim(class_basename((string) ($act->subject_type ?? '')).' '.($act->subject_id ?? '')) ?: '—')
                ->addColumn('ip_address', fn (Activity $act) => $act->properties['ip'] ?? '—')
                ->addColumn('details', function (Activity $act) {
                    $json = json_encode($act->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                    return '<details><summary class="text-primary cursor-pointer">Detail</summary><pre class="small mb-0 mt-1 p-2 rounded bg-body-tertiary" style="max-width:340px;white-space:pre-wrap;">'.e($json).'</pre></details>';
                })
                ->rawColumns(['details'])
                ->toJson();
        }

        return view('activity-log', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'logNames' => Activity::query()->select('log_name')->distinct()->whereNotNull('log_name')->pluck('log_name'),
        ]);
    }
}
