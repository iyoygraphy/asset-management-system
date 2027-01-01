<?php

namespace App\Http\Controllers;

use App\Models\AlertRule;
use App\Models\AppSetting;
use App\Models\AssetCategory;
use App\Models\AssetCustomField;
use App\Models\AssetStatus;
use App\Models\Branch;
use App\Services\AssetTagService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(AssetTagService $tagService)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.view'), 403);

        return view('settings.index', [
            'categories' => AssetCategory::with('fields')->orderBy('name')->get(),
            'statuses' => AssetStatus::withCount('assets')->orderBy('sort_order')->orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'alerts' => AlertRule::orderBy('id')->get(),
            'tagPreview' => $tagService->preview(),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:80'],
            'company_email' => ['nullable', 'email', 'max:190'],
            'company_website' => ['nullable', 'url', 'max:190'],
            'company_tax_id' => ['nullable', 'string', 'max:100'],
            'footer_text' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', 'in:id,en'],
            'currency' => ['required', 'in:IDR,USD,CUSTOM'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'string', 'max:30'],
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_mode' => ['required', 'in:light,dark'],
            'asset_tag_format' => ['required', 'string', 'max:120'],
            'asset_prefix' => ['required', 'string', 'max:16'],
            'depreciation_method' => ['required', 'in:none,straight_line,declining_balance'],
            'depreciation_useful_life_months' => ['required', 'integer', 'min:1', 'max:1200'],
            'depreciation_salvage_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'maintenance_approval_threshold' => ['required', 'numeric', 'min:0'],
            'label_paper' => ['required', 'in:a4_3col,a4_2col,thermal_50x30,thermal_70x40'],
            'signature' => ['nullable', 'image', 'max:2048'],
            'logo_light' => ['nullable', 'image', 'max:4096'],
            'logo_dark' => ['nullable', 'image', 'max:4096'],
            'logo_mini' => ['nullable', 'image', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:1024'],
            'smtp_host' => ['nullable', 'string', 'max:190'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_username' => ['nullable', 'string', 'max:190'],
            'smtp_password' => ['nullable', 'string', 'max:190'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail_from_address' => ['nullable', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:150'],
        ]);

        foreach (['signature', 'logo_light', 'logo_dark', 'logo_mini', 'favicon'] as $file) {
            if ($request->hasFile($file)) {
                $data[$file.'_path'] = $request->file($file)->store('branding', 'public');
            }
            unset($data[$file]);
        }

        if (! empty($data['smtp_host'])) {
            $env = [
                'MAIL_MAILER' => 'smtp',
                'MAIL_HOST' => $data['smtp_host'] ?? '',
                'MAIL_PORT' => $data['smtp_port'] ?? 587,
                'MAIL_USERNAME' => $data['smtp_username'] ?? '',
                'MAIL_ENCRYPTION' => ($data['smtp_encryption'] ?? 'tls') === 'none' ? '' : ($data['smtp_encryption'] ?? 'tls'),
                'MAIL_FROM_ADDRESS' => $data['mail_from_address'] ?? '',
                'MAIL_FROM_NAME' => $data['mail_from_name'] ?? ($data['company_name'] ?? 'Asset Management'),
            ];
            if (! empty($data['smtp_password'])) {
                $env['MAIL_PASSWORD'] = $data['smtp_password'];
            }
            $this->writeEnv($env);
        }

        unset($data['smtp_password']);
        foreach ($data as $key => $value) {
            AppSetting::put($key, $value);
        }

        session(['app_locale' => $data['locale']]);

        $features = [
            'approval_handover', 'approval_transfer', 'approval_maintenance', 'approval_disposal',
            'require_signature', 'require_photo', 'depreciation', 'maintenance',
            'transfers', 'audits', 'disposals', 'self_service',
        ];
        foreach ($features as $feature) {
            AppSetting::put('feature.'.$feature, $request->boolean($feature));
        }

        $labelToggles = [
            'label_show_logo', 'label_show_tag', 'label_show_name',
            'label_show_category', 'label_show_serial', 'label_show_qr', 'label_show_barcode',
        ];
        foreach ($labelToggles as $toggle) {
            AppSetting::put($toggle, $request->boolean($toggle));
        }

        foreach ($request->input('alerts', []) as $id => $values) {
            $rule = AlertRule::find($id);
            if ($rule) {
                $rule->update([
                    'days_before' => max(0, min(365, (int) ($values['days_before'] ?? 30))),
                    'dashboard_enabled' => isset($values['dashboard_enabled']),
                    'email_enabled' => isset($values['email_enabled']),
                    'is_active' => isset($values['is_active']),
                ]);
            }
        }

        return back()->with('success', 'Pengaturan white-label, rule engine, dan pengingat berhasil disimpan.');
    }

    public function switchLocale(string $locale)
    {
        abort_unless(in_array($locale, ['id', 'en'], true), 404);
        session(['app_locale' => $locale]);

        return back();
    }

    public function storeStatus(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'key' => ['required', 'alpha_dash', 'max:40', 'unique:asset_statuses,key'],
            'color' => ['required', 'in:primary,secondary,success,danger,warning,info,purple,orange,teal'],
            'behavior' => ['required', 'in:available,in_use,maintenance,disposed'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['is_terminal'] = $data['behavior'] === 'disposed' || $request->boolean('is_terminal');
        $data['sort_order'] = $data['sort_order'] ?? (AssetStatus::max('sort_order') + 1);
        AssetStatus::create($data);

        return back()->with('success', 'Status aset kustom berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, AssetStatus $status)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'in:primary,secondary,success,danger,warning,info,purple,orange,teal'],
            'behavior' => ['required', 'in:available,in_use,maintenance,disposed'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['is_terminal'] = $data['behavior'] === 'disposed' || $request->boolean('is_terminal');
        $status->update($data);

        return back()->with('success', 'Status aset berhasil diperbarui.');
    }

    public function destroyStatus(AssetStatus $status)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        if ($status->assets()->exists()) {
            return back()->withErrors(['status' => 'Status "'.$status->name.'" sedang digunakan oleh aset dan tidak dapat dihapus.']);
        }
        if (in_array($status->key, ['available', 'in_use', 'maintenance', 'disposed'], true)) {
            return back()->withErrors(['status' => 'Status bawaan sistem tidak dapat dihapus, namun dapat diubah namanya.']);
        }
        $status->delete();

        return back()->with('success', 'Status aset berhasil dihapus.');
    }

    public function storeField(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        $data = $request->validate([
            'category_id' => ['required', 'exists:asset_categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'key' => ['required', 'alpha_dash', 'max:80'],
            'type' => ['required', 'in:text,number,date,select,checkbox,file'],
            'options' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $exists = AssetCustomField::where('category_id', $data['category_id'])->where('key', $data['key'])->exists();
        if ($exists) {
            return back()->withErrors(['key' => 'Key field "'.$data['key'].'" sudah ada pada kategori tersebut.']);
        }

        $data['options'] = $data['type'] === 'select'
            ? array_values(array_filter(array_map('trim', explode(',', (string) ($data['options'] ?? '')))))
            : null;
        $data['is_required'] = $request->boolean('is_required');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        AssetCustomField::create($data);

        return back()->with('success', 'Custom field kategori berhasil ditambahkan.');
    }

    public function updateField(Request $request, AssetCustomField $field)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:text,number,date,select,checkbox,file'],
            'options' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['options'] = $data['type'] === 'select'
            ? array_values(array_filter(array_map('trim', explode(',', (string) ($data['options'] ?? '')))))
            : null;
        $data['is_required'] = $request->boolean('is_required');
        $field->update($data);

        return back()->with('success', 'Custom field berhasil diperbarui.');
    }

    public function destroyField(AssetCustomField $field)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('settings.edit'), 403);
        $field->delete();

        return back()->with('success', 'Custom field berhasil dihapus.');
    }

    private function writeEnv(array $values): void
    {
        $path = base_path('.env');
        if (! file_exists($path) || ! is_writable($path)) {
            return;
        }
        $contents = (string) file_get_contents($path);
        foreach ($values as $key => $value) {
            $escaped = str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '', ''], (string) $value);
            $line = $key.'="'.$escaped.'"';
            if (preg_match('/^'.preg_quote($key, '/').'=.*$/m', $contents)) {
                $contents = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', $line, $contents);
            } else {
                $contents .= "\n".$line;
            }
        }
        file_put_contents($path, $contents, LOCK_EX);
    }
}
