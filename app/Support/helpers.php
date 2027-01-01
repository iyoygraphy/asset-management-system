<?php

use App\Models\AppSetting;
use Carbon\CarbonInterface;

if (! function_exists('app_setting')) {
    function app_setting(string $key, mixed $default = null): mixed
    {
        return AppSetting::get($key, $default);
    }
}

if (! function_exists('feature_enabled')) {
    function feature_enabled(string $feature, bool $default = true): bool
    {
        return (bool) AppSetting::get('feature.'.$feature, $default);
    }
}

if (! function_exists('business_money')) {
    function business_money(float|int|string|null $value): string
    {
        $currency = (string) app_setting('currency', 'IDR');
        $symbol = (string) app_setting('currency_symbol', $currency === 'USD' ? '$' : 'Rp');
        $decimals = $currency === 'USD' ? 2 : 0;
        $decSep = $currency === 'USD' ? '.' : ',';
        $thousandsSep = $currency === 'USD' ? ',' : '.';

        return trim($symbol.' '.number_format((float) ($value ?? 0), $decimals, $decSep, $thousandsSep));
    }
}

if (! function_exists('format_app_date')) {
    function format_app_date(CarbonInterface|string|null $date, bool $withTime = false): string
    {
        if (! $date) {
            return '—';
        }
        try {
            $carbon = $date instanceof CarbonInterface ? $date : \Carbon\Carbon::parse($date);
            $format = (string) app_setting('date_format', 'd/m/Y');

            return $carbon->format($withTime ? $format.' H:i' : $format);
        } catch (\Throwable) {
            return (string) $date;
        }
    }
}

if (! function_exists('business_profile')) {
    function business_profile(): array
    {
        return [
            'name' => (string) app_setting('company_name', config('app.name', 'Asset Manager')),
            'address' => (string) app_setting('company_address', ''),
            'phone' => (string) app_setting('company_phone', ''),
            'email' => (string) app_setting('company_email', ''),
            'website' => (string) app_setting('company_website', ''),
            'tax_id' => (string) app_setting('company_tax_id', ''),
            'footer' => (string) app_setting('footer_text', 'Company Asset Management'),
            'logo_light' => app_setting('logo_light_path'),
            'logo_dark' => app_setting('logo_dark_path'),
            'logo_mini' => app_setting('logo_mini_path'),
            'signature' => app_setting('signature_path'),
        ];
    }
}

if (! function_exists('theme_rgb')) {
    function theme_rgb(?string $hex = null): string
    {
        $color = $hex ?: (string) app_setting('theme_color', '#206bc4');
        $parsed = sscanf($color, '#%02x%02x%02x');
        if (! is_array($parsed) || count($parsed) !== 3 || in_array(null, $parsed, true)) {
            return '32,107,196';
        }

        return implode(',', $parsed);
    }
}
