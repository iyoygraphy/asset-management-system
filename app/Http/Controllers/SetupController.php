<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SetupController extends Controller
{
    private function lockPath(): string
    {
        return storage_path('app/installed.lock');
    }

    public function index()
    {
        if (file_exists($this->lockPath())) {
            return redirect()->route('login');
        }

        return view('setup', [
            'checks' => [
                'PHP 8.3 atau lebih baru (Saat ini: '.PHP_VERSION.')' => version_compare(PHP_VERSION, '8.3.0', '>='),
                'Ekstensi pdo_mysql' => extension_loaded('pdo_mysql'),
                'Ekstensi gd (Logo & PDF)' => extension_loaded('gd'),
                'Ekstensi mbstring' => extension_loaded('mbstring'),
                'Ekstensi intl' => extension_loaded('intl'),
                'Ekstensi openssl' => extension_loaded('openssl'),
                'Ekstensi fileinfo' => extension_loaded('fileinfo'),
                'Ekstensi zip (Excel Import/Export)' => extension_loaded('zip'),
                'Folder storage dapat ditulis' => is_writable(storage_path()),
                'Folder bootstrap/cache dapat ditulis' => is_writable(base_path('bootstrap/cache')),
            ],
        ]);
    }

    public function install(Request $request)
    {
        if (file_exists($this->lockPath())) {
            return redirect()->route('login');
        }

        if (! version_compare(PHP_VERSION, '8.3.0', '>=')) {
            return back()->withErrors(['install' => 'Server memerlukan PHP 8.3 atau lebih baru. Versi saat ini: '.PHP_VERSION]);
        }

        $requiredExt = ['pdo_mysql', 'gd', 'mbstring', 'intl', 'openssl', 'fileinfo', 'zip'];
        $missing = array_values(array_filter($requiredExt, fn ($ext) => ! extension_loaded($ext)));
        if ($missing) {
            return back()->withErrors(['install' => 'Ekstensi PHP wajib belum aktif: '.implode(', ', $missing)]);
        }

        if (! is_writable(storage_path())) {
            return back()->withErrors(['install' => 'Folder storage harus dapat ditulis oleh PHP.']);
        }

        $data = $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
            'company_name' => ['required', 'string', 'max:150'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:190'],
            'admin_password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        try {
            $connection = [
                'driver' => 'mysql',
                'host' => $data['db_host'],
                'port' => $data['db_port'],
                'database' => $data['db_database'],
                'username' => $data['db_username'],
                'password' => $data['db_password'] ?? '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'engine' => null,
                'options' => extension_loaded('pdo_mysql') ? array_filter([\PDO::ATTR_TIMEOUT => 5]) : [],
            ];

            config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
            DB::purge('mysql');
            DB::connection('mysql')->getPdo();

            $this->writeEnv($data);
            Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);

            DemoDataSeeder::seedCoreDefaults($data['company_name']);

            $user = User::updateOrCreate(
                ['email' => $data['admin_email']],
                [
                    'name' => $data['admin_name'],
                    'password' => Hash::make($data['admin_password']),
                ]
            );
            $user->syncRoles(['Super Admin']);

            if ($request->boolean('demo_data')) {
                DemoDataSeeder::seedDemoRecords($user);
            }

            try {
                Artisan::call('storage:link');
            } catch (\Throwable) {
                // Fallback if symlink is restricted on shared hosting
            }

            if (! is_dir(dirname($this->lockPath()))) {
                mkdir(dirname($this->lockPath()), 0775, true);
            }
            file_put_contents($this->lockPath(), now()->toIso8601String());

            return redirect()->route('login')->with('success', 'Instalasi selesai! Silakan masuk dengan akun Super Admin Anda.');
        } catch (\Throwable $exception) {
            return back()
                ->withInput($request->except(['db_password', 'admin_password', 'admin_password_confirmation']))
                ->withErrors(['install' => 'Instalasi gagal: '.$exception->getMessage()]);
        }
    }

    private function writeEnv(array $data): void
    {
        $path = base_path('.env');
        $contents = file_exists($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));
        if (! str_contains($contents, 'APP_KEY=') || preg_match('/^APP_KEY=$/m', $contents)) {
            $contents = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $contents);
        }

        $values = [
            'APP_NAME' => $data['company_name'],
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ];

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
