<?php

namespace Database\Seeders;

use App\Models\AlertRule;
use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetCustomField;
use App\Models\AssetEvent;
use App\Models\AssetModel;
use App\Models\AssetStatus;
use App\Models\AssetTransfer;
use App\Models\AuditResult;
use App\Models\AuditSession;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\MaintenanceTicket;
use App\Models\Room;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetTagService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DemoDataSeeder extends Seeder
{
    public static function seedCoreDefaults(string $companyName = 'PT Nusantara Asset Prima'): void
    {
        $modules = ['assets', 'handover', 'transfers', 'maintenance', 'audits', 'disposals', 'reports', 'settings', 'users', 'roles', 'masters'];
        $actions = ['view', 'create', 'edit', 'delete', 'approve', 'export'];

        $allPermissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $allPermissions[] = Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($allPermissions);

        $roleMatrix = [
            'GA Admin' => [
                'assets.view', 'assets.create', 'assets.edit', 'assets.delete', 'assets.approve', 'assets.export',
                'handover.view', 'handover.create', 'handover.edit', 'handover.approve', 'handover.export',
                'transfers.view', 'transfers.create', 'transfers.edit', 'transfers.approve', 'transfers.export',
                'maintenance.view', 'maintenance.create', 'maintenance.edit', 'maintenance.approve',
                'audits.view', 'audits.create', 'audits.edit', 'audits.export',
                'disposals.view', 'disposals.create', 'disposals.approve',
                'reports.view', 'reports.export', 'masters.view', 'masters.create', 'masters.edit',
            ],
            'IT Asset Manager' => [
                'assets.view', 'assets.create', 'assets.edit', 'assets.export',
                'handover.view', 'handover.create', 'handover.approve', 'handover.export',
                'transfers.view', 'transfers.create', 'transfers.approve',
                'maintenance.view', 'maintenance.create', 'maintenance.edit', 'maintenance.approve',
                'audits.view', 'audits.create', 'audits.edit', 'audits.export',
                'disposals.view', 'disposals.create',
                'reports.view', 'reports.export',
            ],
            'Finance Auditor' => [
                'assets.view', 'assets.export',
                'handover.view', 'handover.export',
                'transfers.view', 'transfers.export',
                'maintenance.view',
                'audits.view', 'audits.create', 'audits.edit', 'audits.export',
                'disposals.view', 'disposals.approve',
                'reports.view', 'reports.export',
            ],
            'Kepala Cabang' => [
                'assets.view', 'assets.create', 'assets.edit', 'assets.export',
                'handover.view', 'handover.create', 'handover.approve',
                'transfers.view', 'transfers.create', 'transfers.approve',
                'maintenance.view', 'maintenance.create', 'maintenance.approve',
                'audits.view', 'audits.create', 'audits.edit',
                'disposals.view', 'disposals.create',
                'reports.view', 'reports.export',
            ],
            'Karyawan' => [
                'assets.view',
            ],
        ];

        foreach ($roleMatrix as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions(Permission::whereIn('name', $perms)->get());
        }

        $statuses = [
            ['available', 'Siap Pakai', 'success', 'available', false, 1],
            ['in_use', 'Dipakai Karyawan', 'primary', 'in_use', false, 2],
            ['maintenance', 'Servis Vendor', 'warning', 'maintenance', false, 3],
            ['quarantine', 'Karantina', 'orange', 'maintenance', false, 4],
            ['auction_pending', 'Menunggu Lelang', 'purple', 'available', false, 5],
            ['disposed', 'Disposed / Dihapus', 'secondary', 'disposed', true, 6],
        ];

        foreach ($statuses as [$key, $name, $color, $behavior, $terminal, $sort]) {
            AssetStatus::firstOrCreate(
                ['key' => $key],
                ['name' => $name, 'color' => $color, 'behavior' => $behavior, 'is_terminal' => $terminal, 'sort_order' => $sort]
            );
        }

        $alerts = [
            ['warranty', 'Garansi aset segera berakhir', 30],
            ['maintenance', 'Jadwal servis rutin / preventive', 14],
            ['document', 'Dokumen, STNK/KIR, & kalibrasi berakhir', 30],
            ['audit', 'Jadwal audit fisik jatuh tempo', 7],
        ];

        foreach ($alerts as [$eventKey, $label, $days]) {
            AlertRule::firstOrCreate(
                ['event_key' => $eventKey],
                ['label' => $label, 'days_before' => $days, 'dashboard_enabled' => true, 'email_enabled' => false, 'is_active' => true]
            );
        }

        $settings = [
            'company_name' => $companyName,
            'company_address' => 'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan 12190',
            'company_phone' => '(021) 555-0192',
            'company_email' => 'assets@company.co.id',
            'company_website' => 'https://company.co.id',
            'company_tax_id' => '01.234.567.8-901.000',
            'currency' => 'IDR',
            'currency_symbol' => 'Rp',
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd/m/Y',
            'theme_mode' => 'light',
            'theme_color' => '#206bc4',
            'asset_tag_format' => '{PREFIX}-{CABANG}-{KATEGORI}-{YYYY}-{SEQ:4}',
            'asset_prefix' => 'AST',
            'footer_text' => 'Company Asset Management & Audit Tracking System',
            'depreciation_method' => 'straight_line',
            'depreciation_useful_life_months' => 60,
            'depreciation_salvage_percent' => 10,
            'maintenance_approval_threshold' => 2500000,
            'label_paper' => 'a4_3col',
            'label_show_logo' => true,
            'label_show_tag' => true,
            'label_show_name' => true,
            'label_show_category' => true,
            'label_show_serial' => false,
            'label_show_qr' => true,
            'label_show_barcode' => true,
        ];

        foreach ($settings as $key => $value) {
            if (AppSetting::get($key) === null) {
                AppSetting::put($key, $value);
            }
        }

        $features = [
            'approval_handover' => true,
            'approval_transfer' => true,
            'approval_maintenance' => true,
            'approval_disposal' => true,
            'require_signature' => false,
            'require_photo' => false,
            'depreciation' => true,
            'maintenance' => true,
            'transfers' => true,
            'audits' => true,
            'disposals' => true,
            'self_service' => true,
        ];

        foreach ($features as $key => $value) {
            if (AppSetting::get('feature.'.$key) === null) {
                AppSetting::put('feature.'.$key, $value);
            }
        }
    }

    public static function seedDemoRecords(?User $adminUser = null): void
    {
        $actorId = $adminUser?->id ?? User::first()?->id;

        $jkt = Branch::firstOrCreate(['code' => 'JKT'], ['name' => 'Kantor Pusat Jakarta', 'address' => 'Jl. Jend. Sudirman Kav. 52, Jakarta', 'pic_name' => 'Budi Santoso', 'phone' => '021-5550192', 'is_active' => true]);
        $sby = Branch::firstOrCreate(['code' => 'SBY'], ['name' => 'Cabang Surabaya', 'address' => 'Jl. Basuki Rahmat No. 88, Surabaya', 'pic_name' => 'Rina Kusuma', 'phone' => '031-5550842', 'is_active' => true]);

        $bldJkt = Building::firstOrCreate(['branch_id' => $jkt->id, 'name' => 'Gedung Utama Sudirman']);
        $bldSby = Building::firstOrCreate(['branch_id' => $sby->id, 'name' => 'Gedung Operasional Surabaya']);

        $roomIt = Room::firstOrCreate(['branch_id' => $jkt->id, 'code' => 'RM-IT'], ['building_id' => $bldJkt->id, 'name' => 'Ruang IT & Server']);
        $roomOps = Room::firstOrCreate(['branch_id' => $jkt->id, 'code' => 'RM-OPS'], ['building_id' => $bldJkt->id, 'name' => 'Area Kerja Lantai 5']);
        $roomGar = Room::firstOrCreate(['branch_id' => $jkt->id, 'code' => 'RM-GAR'], ['building_id' => $bldJkt->id, 'name' => 'Garasi Armada Pusat']);
        $roomSby = Room::firstOrCreate(['branch_id' => $sby->id, 'code' => 'RM-SBY1'], ['building_id' => $bldSby->id, 'name' => 'Workshop & Gudang Alat']);

        $deptIt = Department::firstOrCreate(['branch_id' => $jkt->id, 'name' => 'Information Technology'], ['code' => 'IT', 'is_active' => true]);
        $deptGa = Department::firstOrCreate(['branch_id' => $jkt->id, 'name' => 'General Affairs'], ['code' => 'GA', 'is_active' => true]);
        $deptFin = Department::firstOrCreate(['branch_id' => $jkt->id, 'name' => 'Finance & Accounting'], ['code' => 'FIN', 'is_active' => true]);
        $deptOps = Department::firstOrCreate(['branch_id' => $sby->id, 'name' => 'Operations & Produksi'], ['code' => 'OPS', 'is_active' => true]);

        $empUser = User::firstOrCreate(
            ['email' => 'karyawan@demo.local'],
            ['name' => 'Andi Pratama', 'password' => Hash::make('Password123!'), 'branch_id' => $jkt->id, 'department_id' => $deptIt->id]
        );
        if (! $empUser->hasAnyRole(['Super Admin', 'Karyawan'])) {
            $empUser->assignRole('Karyawan');
        }

        $emp1 = Employee::firstOrCreate(['employee_no' => 'EMP-001'], ['branch_id' => $jkt->id, 'department_id' => $deptIt->id, 'user_id' => $empUser->id, 'name' => 'Andi Pratama', 'position' => 'Senior Software Engineer', 'email' => 'karyawan@demo.local', 'phone' => '0812-3456-7890']);
        $emp2 = Employee::firstOrCreate(['employee_no' => 'EMP-002'], ['branch_id' => $jkt->id, 'department_id' => $deptGa->id, 'name' => 'Siti Rahmawati', 'position' => 'GA Coordinator', 'email' => 'siti@company.co.id', 'phone' => '0813-2222-3344']);
        $emp3 = Employee::firstOrCreate(['employee_no' => 'EMP-003'], ['branch_id' => $jkt->id, 'department_id' => $deptFin->id, 'name' => 'Dimas Wijaya', 'position' => 'Finance Controller', 'email' => 'dimas@company.co.id', 'phone' => '0811-9876-5432']);
        $emp4 = Employee::firstOrCreate(['employee_no' => 'EMP-004'], ['branch_id' => $sby->id, 'department_id' => $deptOps->id, 'name' => 'Hendra Gunawan', 'position' => 'Supervisor Teknik', 'email' => 'hendra@company.co.id', 'phone' => '0815-7777-8899']);

        $vIt = Vendor::firstOrCreate(['name' => 'PT Bhinneka Solusi Teknologi'], ['contact_name' => 'Reza Mahendra', 'email' => 'sales@bhinnekasolusi.co.id', 'phone' => '021-5001234', 'address' => 'Jakarta Pusat']);
        $vAuto = Vendor::firstOrCreate(['name' => 'Auto2000 Sudirman'], ['contact_name' => 'Dewi Lestari', 'email' => 'fleet@auto2000.example', 'phone' => '021-5008899', 'address' => 'Jakarta Selatan']);
        $vInd = Vendor::firstOrCreate(['name' => 'CV Karya Mesin Nusantara'], ['contact_name' => 'Agus Salim', 'email' => 'service@karyamesin.example', 'phone' => '031-7004455', 'address' => 'Surabaya']);

        $bLenovo = Brand::firstOrCreate(['name' => 'Lenovo']);
        $bApple = Brand::firstOrCreate(['name' => 'Apple']);
        $bToyota = Brand::firstOrCreate(['name' => 'Toyota']);
        $bHonda = Brand::firstOrCreate(['name' => 'Honda Power']);
        $bDaikin = Brand::firstOrCreate(['name' => 'Daikin']);

        $mThinkpad = AssetModel::firstOrCreate(['brand_id' => $bLenovo->id, 'name' => 'ThinkPad X1 Carbon Gen 12']);
        $mMacbook = AssetModel::firstOrCreate(['brand_id' => $bApple->id, 'name' => 'MacBook Pro 14 M4']);
        $mInnova = AssetModel::firstOrCreate(['brand_id' => $bToyota->id, 'name' => 'Innova Zenix G Hybrid']);
        $mGenset = AssetModel::firstOrCreate(['brand_id' => $bHonda->id, 'name' => 'EU70is Inverter 7kVA']);
        $mAc = AssetModel::firstOrCreate(['brand_id' => $bDaikin->id, 'name' => 'VRV Commercial 5 PK']);

        $catIt = AssetCategory::firstOrCreate(['code' => 'IT'], ['name' => 'Perangkat IT & Laptop', 'description' => 'Laptop, PC, server, jaringan', 'depreciation_method' => 'straight_line', 'useful_life_months' => 48, 'salvage_value' => 1000000]);
        $catVhc = AssetCategory::firstOrCreate(['code' => 'VHC'], ['name' => 'Kendaraan Operasional', 'description' => 'Mobil dan motor dinas', 'depreciation_method' => 'declining_balance', 'useful_life_months' => 96, 'salvage_value' => 50000000]);
        $catMch = AssetCategory::firstOrCreate(['code' => 'MCH'], ['name' => 'Mesin & Alat Kerja', 'description' => 'Genset, mesin produksi, alat ukur', 'depreciation_method' => 'straight_line', 'useful_life_months' => 72, 'salvage_value' => 5000000]);
        $catOff = AssetCategory::firstOrCreate(['code' => 'OFF'], ['name' => 'Peralatan Kantor', 'description' => 'AC, proyektor, furnitur', 'depreciation_method' => 'straight_line', 'useful_life_months' => 60, 'salvage_value' => 500000]);

        $customFields = [
            [$catIt->id, 'Processor', 'processor', 'text', null, false, 1],
            [$catIt->id, 'RAM', 'ram', 'select', ['8 GB', '16 GB', '32 GB', '64 GB'], false, 2],
            [$catIt->id, 'Storage', 'storage', 'text', null, false, 3],
            [$catIt->id, 'OS License', 'os_license', 'text', null, false, 4],
            [$catIt->id, 'MAC Address', 'mac_address', 'text', null, false, 5],
            [$catVhc->id, 'No. Polisi', 'plate_number', 'text', null, true, 1],
            [$catVhc->id, 'No. Rangka', 'chassis_number', 'text', null, false, 2],
            [$catVhc->id, 'Masa Berlaku STNK / KIR', 'stnk_expiry', 'date', null, false, 3],
            [$catMch->id, 'Daya (kW)', 'power_kw', 'number', null, false, 1],
            [$catMch->id, 'Jadwal Kalibrasi', 'calibration_due', 'date', null, false, 2],
            [$catMch->id, 'Kapasitas', 'capacity', 'text', null, false, 3],
        ];
        foreach ($customFields as [$catId, $name, $key, $type, $options, $req, $sort]) {
            AssetCustomField::firstOrCreate(
                ['category_id' => $catId, 'key' => $key],
                ['name' => $name, 'type' => $type, 'options' => $options, 'is_required' => $req, 'sort_order' => $sort]
            );
        }

        if (Asset::count() > 0) {
            return;
        }

        $stAvailable = AssetStatus::where('key', 'available')->first();
        $stInUse = AssetStatus::where('key', 'in_use')->first();
        $stMaint = AssetStatus::where('key', 'maintenance')->first();
        $tagService = app(AssetTagService::class);

        $sampleAssets = [
            [
                'name' => 'Laptop Lenovo ThinkPad X1 Carbon #1',
                'serial_number' => 'PF4X1C2025001',
                'category' => $catIt, 'status' => $stInUse, 'branch' => $jkt, 'department' => $deptIt, 'room' => $roomIt,
                'employee' => $emp1, 'vendor' => $vIt, 'brand' => $bLenovo, 'model' => $mThinkpad,
                'invoice_number' => 'INV/2025/01/0891', 'purchase_date' => now()->subMonths(14), 'purchase_cost' => 26500000,
                'warranty_until' => now()->addDays(20),
                'specifications' => ['processor' => 'Intel Core Ultra 7 155U', 'ram' => '32 GB', 'storage' => '1 TB NVMe SSD', 'os_license' => 'Windows 11 Pro OEM', 'mac_address' => '4C:CC:6A:11:22:01'],
            ],
            [
                'name' => 'MacBook Pro 14 M4 Pro Finance',
                'serial_number' => 'C02M4PRO9982',
                'category' => $catIt, 'status' => $stInUse, 'branch' => $jkt, 'department' => $deptFin, 'room' => $roomOps,
                'employee' => $emp3, 'vendor' => $vIt, 'brand' => $bApple, 'model' => $mMacbook,
                'invoice_number' => 'INV/2025/08/1120', 'purchase_date' => now()->subMonths(9), 'purchase_cost' => 34900000,
                'warranty_until' => now()->addMonths(15),
                'specifications' => ['processor' => 'Apple M4 Pro 12-Core', 'ram' => '32 GB', 'storage' => '1 TB SSD', 'os_license' => 'macOS Sequoia', 'mac_address' => 'A4:83:E7:45:90:12'],
            ],
            [
                'name' => 'Laptop Cadangan ThinkPad X1 #2',
                'serial_number' => 'PF4X1C2026014',
                'category' => $catIt, 'status' => $stAvailable, 'branch' => $jkt, 'department' => $deptIt, 'room' => $roomIt,
                'employee' => null, 'vendor' => $vIt, 'brand' => $bLenovo, 'model' => $mThinkpad,
                'invoice_number' => 'INV/2026/02/0044', 'purchase_date' => now()->subMonths(4), 'purchase_cost' => 27200000,
                'warranty_until' => now()->addMonths(20),
                'specifications' => ['processor' => 'Intel Core Ultra 7', 'ram' => '16 GB', 'storage' => '512 GB NVMe SSD', 'os_license' => 'Windows 11 Pro OEM', 'mac_address' => '4C:CC:6A:11:22:14'],
            ],
            [
                'name' => 'Toyota Innova Zenix Operasional Direksi',
                'serial_number' => 'MHFX8EM39P019283',
                'category' => $catVhc, 'status' => $stInUse, 'branch' => $jkt, 'department' => $deptGa, 'room' => $roomGar,
                'employee' => $emp2, 'vendor' => $vAuto, 'brand' => $bToyota, 'model' => $mInnova,
                'invoice_number' => 'INV/AUTO/2024/772', 'purchase_date' => now()->subMonths(26), 'purchase_cost' => 475000000,
                'warranty_until' => now()->addMonths(10),
                'specifications' => ['plate_number' => 'B 1928 NAP', 'chassis_number' => 'MHFX8EM39P019283', 'stnk_expiry' => now()->addDays(18)->toDateString()],
            ],
            [
                'name' => 'Genset Honda Inverter 7kVA Surabaya',
                'serial_number' => 'HND-EU70-2024-88',
                'category' => $catMch, 'status' => $stMaint, 'branch' => $sby, 'department' => $deptOps, 'room' => $roomSby,
                'employee' => $emp4, 'vendor' => $vInd, 'brand' => $bHonda, 'model' => $mGenset,
                'invoice_number' => 'INV/KMN/2024/410', 'purchase_date' => now()->subMonths(22), 'purchase_cost' => 68500000,
                'warranty_until' => now()->addDays(10),
                'specifications' => ['power_kw' => '7', 'calibration_due' => now()->addDays(12)->toDateString(), 'capacity' => '7000 VA / 19.2 L'],
            ],
            [
                'name' => 'AC Central Daikin VRV Lantai 5',
                'serial_number' => 'DKN-VRV5-88219',
                'category' => $catOff, 'status' => $stAvailable, 'branch' => $jkt, 'department' => $deptGa, 'room' => $roomOps,
                'employee' => null, 'vendor' => $vInd, 'brand' => $bDaikin, 'model' => $mAc,
                'invoice_number' => 'INV/OFF/2025/212', 'purchase_date' => now()->subMonths(16), 'purchase_cost' => 42000000,
                'warranty_until' => now()->addMonths(8),
                'specifications' => [],
            ],
        ];

        $createdAssets = [];
        foreach ($sampleAssets as $row) {
            $tag = $tagService->next($row['branch'], $row['category']);
            $asset = Asset::create([
                'asset_tag' => $tag,
                'name' => $row['name'],
                'serial_number' => $row['serial_number'],
                'barcode' => $tag,
                'category_id' => $row['category']->id,
                'status_id' => $row['status']->id,
                'branch_id' => $row['branch']->id,
                'department_id' => $row['department']->id,
                'room_id' => $row['room']->id,
                'employee_id' => $row['employee']?->id,
                'vendor_id' => $row['vendor']->id,
                'brand_id' => $row['brand']->id,
                'model_id' => $row['model']->id,
                'invoice_number' => $row['invoice_number'],
                'purchase_date' => $row['purchase_date'],
                'purchase_cost' => $row['purchase_cost'],
                'warranty_until' => $row['warranty_until'],
                'specifications' => $row['specifications'],
                'created_by' => $actorId,
            ]);
            AssetEvent::create([
                'asset_id' => $asset->id,
                'user_id' => $actorId,
                'event_type' => 'registered',
                'summary' => 'Aset didaftarkan ke sistem',
            ]);
            $createdAssets[] = $asset;
        }

        if ($actorId && count($createdAssets) >= 5) {
            $handover = Handover::create([
                'number' => 'BAST-'.now()->format('ymd').'-DEMO1',
                'employee_id' => $emp1->id,
                'room_id' => $roomIt->id,
                'created_by' => $actorId,
                'approved_by' => $actorId,
                'approved_at' => now()->subDays(10),
                'type' => 'checkout',
                'status' => 'completed',
                'condition_before' => 'Baik',
                'notes' => 'Penyerahan perangkat kerja harian tim IT.',
            ]);
            $handover->assets()->sync([$createdAssets[0]->id]);

            $transfer = AssetTransfer::create([
                'number' => 'TRF-'.now()->format('ymd').'-DEMO1',
                'from_branch_id' => $jkt->id,
                'from_department_id' => $deptIt->id,
                'from_room_id' => $roomIt->id,
                'to_branch_id' => $sby->id,
                'to_department_id' => $deptOps->id,
                'to_room_id' => $roomSby->id,
                'status' => 'pending_approval',
                'created_by' => $actorId,
                'notes' => 'Alokasi laptop cadangan ke operasional Surabaya.',
            ]);
            $transfer->assets()->sync([$createdAssets[2]->id]);

            MaintenanceTicket::create([
                'number' => 'MNT-'.now()->format('ymd').'-DEMO1',
                'asset_id' => $createdAssets[4]->id,
                'vendor_id' => $vInd->id,
                'type' => 'corrective',
                'recurrence' => 'quarterly',
                'status' => 'in_progress',
                'title' => 'Overhaul injektor & penggantian oli genset',
                'description' => 'Tegangan sempat tidak stabil saat uji beban.',
                'scheduled_at' => now()->addDays(5),
                'started_at' => now()->subDays(2),
                'cost' => 1850000,
                'created_by' => $actorId,
            ]);

            MaintenanceTicket::create([
                'number' => 'MNT-'.now()->subMonths(1)->format('ymd').'-DEMO2',
                'asset_id' => $createdAssets[3]->id,
                'vendor_id' => $vAuto->id,
                'type' => 'preventive',
                'recurrence' => 'quarterly',
                'status' => 'completed',
                'title' => 'Servis berkala 30.000 km',
                'scheduled_at' => now()->subMonths(1),
                'started_at' => now()->subMonths(1),
                'completed_at' => now()->subMonths(1)->addDay(),
                'next_scheduled_at' => now()->addMonths(2),
                'cost' => 2350000,
                'created_by' => $actorId,
            ]);

            $audit = AuditSession::create([
                'number' => 'AUD-'.now()->format('ymd').'-DEMO1',
                'name' => 'Audit Aset Kantor Pusat Semester 2',
                'branch_id' => $jkt->id,
                'status' => 'in_progress',
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(5),
                'notes' => 'Audit fisik semesteran seluruh aset Jakarta.',
                'created_by' => $actorId,
            ]);

            AuditResult::create([
                'audit_session_id' => $audit->id,
                'asset_id' => $createdAssets[0]->id,
                'result' => 'verified',
                'observed_location' => 'Ruang IT & Server',
                'notes' => 'Fisik lengkap dengan charger.',
                'checked_by' => $actorId,
            ]);
            AuditResult::create([
                'audit_session_id' => $audit->id,
                'asset_id' => $createdAssets[1]->id,
                'result' => 'misplaced',
                'observed_location' => 'Ruang Meeting Lt. 3',
                'notes' => 'Dipakai presentasi, belum kembali ke meja Finance.',
                'checked_by' => $actorId,
            ]);
        }
    }

    public function run(): void
    {
        self::seedCoreDefaults();
        self::seedDemoRecords();
    }
}
