<?php

use App\Providers\AppServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Barryvdh\DomPDF\ServiceProvider as DomPdfServiceProvider;
use Maatwebsite\Excel\ExcelServiceProvider;
use Yajra\DataTables\DataTablesServiceProvider;

return [
    AppServiceProvider::class,
    PermissionServiceProvider::class,
    ActivitylogServiceProvider::class,
    DomPdfServiceProvider::class,
    ExcelServiceProvider::class,
    DataTablesServiceProvider::class,
];
