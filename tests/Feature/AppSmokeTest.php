<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_loads(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    public function test_install_page_loads_when_unlocked(): void
    {
        $lock = storage_path('app/installed.lock');
        $existed = file_exists($lock);
        if ($existed) {
            rename($lock, $lock.'.bak');
        }

        try {
            $response = $this->get('/install');
            $response->assertOk();
        } finally {
            if ($existed && file_exists($lock.'.bak')) {
                rename($lock.'.bak', $lock);
            }
        }
    }

    public function test_demo_seeder_populates_core_roles_and_assets(): void
    {
        DemoDataSeeder::seedCoreDefaults('PT Demo Nusantara');

        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@demo.test',
            'password' => Hash::make('Password123!'),
        ]);
        $admin->syncRoles(['Super Admin']);

        DemoDataSeeder::seedDemoRecords($admin);

        $this->assertGreaterThan(0, Asset::count());
        $this->assertTrue($admin->hasRole('Super Admin'));
    }
}
