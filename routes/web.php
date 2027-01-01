<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposalController;
use App\Http\Controllers\EmployeeSelfServiceController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return file_exists(storage_path('app/installed.lock'))
        ? (auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))
        : redirect()->route('setup');
});

Route::get('/install', [SetupController::class, 'index'])->name('setup');
Route::post('/install', [SetupController::class, 'install'])->name('setup.install')->middleware('throttle:5,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store')->middleware('throttle:8,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::post('/locale/{locale}', [SettingsController::class, 'switchLocale'])->name('locale.switch');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Employee Self-Service
    Route::get('/my-assets', [EmployeeSelfServiceController::class, 'index'])->name('self-service.index');
    Route::post('/my-assets/report', [EmployeeSelfServiceController::class, 'reportIssue'])->name('self-service.report');

    // Core Asset Registry
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
    Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::post('/assets/bulk', [AssetController::class, 'bulkAction'])->name('assets.bulk');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('assets.show');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->whereNumber('asset')->name('assets.edit');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('assets.update');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->whereNumber('asset')->name('assets.destroy');
    Route::post('/assets/{asset}/attachments', [AssetController::class, 'storeAttachment'])->whereNumber('asset')->name('assets.attachments.store');
    Route::delete('/assets/{asset}/attachments/{attachment}', [AssetController::class, 'destroyAttachment'])->whereNumber(['asset', 'attachment'])->name('assets.attachments.destroy');

    Route::get('/assets/labels/print', [BarcodeController::class, 'labels'])->name('assets.labels');
    Route::post('/assets/import', [ImportController::class, 'import'])->name('assets.import');
    Route::get('/assets/import/template.csv', [ImportController::class, 'template'])->name('assets.import.template');
    Route::get('/assets/import/template.xlsx', [ImportController::class, 'templateExcel'])->name('assets.import.template.xlsx');

    // Scanner & Select2 Remote AJAX Lookups
    Route::get('/scanner', [ScannerController::class, 'index'])->name('scanner');
    Route::get('/scanner/lookup', [ScannerController::class, 'lookup'])->name('scanner.lookup');
    Route::get('/lookup/{type}', [ScannerController::class, 'options'])->name('lookup.options');

    // Handovers (Check-Out / Check-In & BAST)
    Route::get('/handovers', [HandoverController::class, 'index'])->name('handovers.index');
    Route::post('/handovers', [HandoverController::class, 'store'])->name('handovers.store');
    Route::get('/handovers/{handover}/document.pdf', [HandoverController::class, 'pdf'])->whereNumber('handover')->name('handovers.pdf');
    Route::post('/handovers/{handover}/approve', [HandoverController::class, 'approve'])->whereNumber('handover')->name('handovers.approve');
    Route::post('/handovers/{handover}/reject', [HandoverController::class, 'reject'])->whereNumber('handover')->name('handovers.reject');

    // Transfers / Mutasi
    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::post('/transfers/{transfer}/approve', [TransferController::class, 'approve'])->whereNumber('transfer')->name('transfers.approve');
    Route::post('/transfers/{transfer}/reject', [TransferController::class, 'reject'])->whereNumber('transfer')->name('transfers.reject');
    Route::post('/transfers/{transfer}/receive', [TransferController::class, 'receive'])->whereNumber('transfer')->name('transfers.receive');
    Route::get('/transfers/{transfer}/document.pdf', [TransferController::class, 'pdf'])->whereNumber('transfer')->name('transfers.pdf');

    // Physical Audits & Opname
    Route::get('/audits', [AuditController::class, 'index'])->name('audits.index');
    Route::post('/audits', [AuditController::class, 'store'])->name('audits.store');
    Route::get('/audits/{audit}', [AuditController::class, 'show'])->whereNumber('audit')->name('audits.show');
    Route::post('/audits/{audit}/scan', [AuditController::class, 'scan'])->whereNumber('audit')->name('audits.scan');
    Route::post('/audits/{audit}/mark-missing', [AuditController::class, 'markUnscannedMissing'])->whereNumber('audit')->name('audits.mark_missing');
    Route::post('/audits/{audit}/close', [AuditController::class, 'close'])->whereNumber('audit')->name('audits.close');
    Route::get('/audits/{audit}/report.pdf', [AuditController::class, 'pdf'])->whereNumber('audit')->name('audits.pdf');

    // Maintenance & Warranty
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::post('/maintenance/{ticket}/approve', [MaintenanceController::class, 'approve'])->whereNumber('ticket')->name('maintenance.approve');
    Route::post('/maintenance/{ticket}/reject', [MaintenanceController::class, 'reject'])->whereNumber('ticket')->name('maintenance.reject');
    Route::patch('/maintenance/{ticket}', [MaintenanceController::class, 'update'])->whereNumber('ticket')->name('maintenance.update');

    // Disposals / End-of-Life
    Route::get('/disposals', [DisposalController::class, 'index'])->name('disposals.index');
    Route::post('/disposals', [DisposalController::class, 'store'])->name('disposals.store');
    Route::post('/disposals/{disposal}/approve', [DisposalController::class, 'approve'])->whereNumber('disposal')->name('disposals.approve');
    Route::post('/disposals/{disposal}/reject', [DisposalController::class, 'reject'])->whereNumber('disposal')->name('disposals.reject');
    Route::get('/disposals/{disposal}/document.pdf', [DisposalController::class, 'pdf'])->whereNumber('disposal')->name('disposals.pdf');

    // Reports & 1-Click Backup
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/assets.xlsx', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/reports/assets.pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/reports/export/{type}.xlsx', [ReportController::class, 'exportExcelByType'])->name('reports.export.excel');
    Route::get('/reports/export/{type}.pdf', [ReportController::class, 'exportPdfByType'])->name('reports.export.pdf');
    Route::get('/reports/database.sql', [ReportController::class, 'backup'])->name('reports.backup');

    // Admin Control Center & RBAC
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/statuses', [SettingsController::class, 'storeStatus'])->name('settings.statuses.store');
    Route::put('/settings/statuses/{status}', [SettingsController::class, 'updateStatus'])->whereNumber('status')->name('settings.statuses.update');
    Route::delete('/settings/statuses/{status}', [SettingsController::class, 'destroyStatus'])->whereNumber('status')->name('settings.statuses.destroy');
    Route::post('/settings/custom-fields', [SettingsController::class, 'storeField'])->name('settings.fields.store');
    Route::put('/settings/custom-fields/{field}', [SettingsController::class, 'updateField'])->whereNumber('field')->name('settings.fields.update');
    Route::delete('/settings/custom-fields/{field}', [SettingsController::class, 'destroyField'])->whereNumber('field')->name('settings.fields.destroy');

    Route::get('/access/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/access/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/access/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->name('roles.update');
    Route::delete('/access/roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->name('roles.destroy');

    Route::get('/access/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::post('/access/users', [UserAdminController::class, 'store'])->name('users.store');
    Route::put('/access/users/{user}/scope', [UserAdminController::class, 'updateScope'])->whereNumber('user')->name('users.scope');
    Route::delete('/access/users/{user}', [UserAdminController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

    Route::get('/masters', [MasterDataController::class, 'index'])->name('masters.index');
    Route::post('/masters', [MasterDataController::class, 'store'])->name('masters.store');
    Route::put('/masters/{type}/{id}', [MasterDataController::class, 'update'])->whereNumber('id')->name('masters.update');
    Route::delete('/masters/{type}/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('masters.destroy');

    Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
