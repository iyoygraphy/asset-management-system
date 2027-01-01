<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyAppSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if (file_exists(storage_path('app/installed.lock')) || app()->runningUnitTests()) {
            $locale = session('app_locale') ?: app_setting('locale', 'id');
            if (! in_array($locale, ['id', 'en'], true)) {
                $locale = 'id';
            }
            app()->setLocale($locale);
            \Carbon\Carbon::setLocale($locale);

            $timezone = app_setting('timezone', 'Asia/Jakarta');
            if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }

            $smtpHost = app_setting('smtp_host');
            if ($smtpHost) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $smtpHost,
                    'mail.mailers.smtp.port' => (int) app_setting('smtp_port', 587),
                    'mail.mailers.smtp.username' => app_setting('smtp_username'),
                    'mail.mailers.smtp.encryption' => app_setting('smtp_encryption') === 'none' ? null : app_setting('smtp_encryption', 'tls'),
                    'mail.from.address' => app_setting('mail_from_address') ?: config('mail.from.address'),
                    'mail.from.name' => app_setting('mail_from_name') ?: app_setting('company_name', config('app.name')),
                ]);
            }
        }

        return $next($request);
    }
}
