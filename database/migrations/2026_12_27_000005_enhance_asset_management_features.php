<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('activitylog.table_name', 'activity_log'), function (Blueprint $table) {
            if (! Schema::hasColumn(config('activitylog.table_name', 'activity_log'), 'event')) {
                $table->string('event')->nullable()->after('subject_type');
            }
            if (! Schema::hasColumn(config('activitylog.table_name', 'activity_log'), 'batch_uuid')) {
                $table->uuid('batch_uuid')->nullable()->after('properties');
            }
        });

        Schema::table('asset_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('asset_categories', 'use_global_depreciation')) {
                $table->boolean('use_global_depreciation')->default(false)->after('salvage_value');
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'position')) {
                $table->string('position', 120)->nullable()->after('name');
            }
        });

        Schema::table('handovers', function (Blueprint $table) {
            if (! Schema::hasColumn('handovers', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->foreignId('rejected_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable()->after('rejected_by');
                $table->unsignedBigInteger('auto_maintenance_ticket_id')->nullable()->after('evidence_path');
            }
        });

        Schema::table('asset_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('asset_transfers', 'from_department_id')) {
                $table->foreignId('from_department_id')->nullable()->after('from_branch_id')->constrained('departments')->nullOnDelete();
                $table->foreignId('from_room_id')->nullable()->after('from_department_id')->constrained('rooms')->nullOnDelete();
                $table->foreignId('to_department_id')->nullable()->after('to_branch_id')->constrained('departments')->nullOnDelete();
                $table->foreignId('rejected_by')->nullable()->after('received_by')->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable()->after('rejected_by');
            }
        });

        Schema::table('maintenance_tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('maintenance_tickets', 'recurrence')) {
                $table->string('recurrence', 32)->default('none')->after('type');
                $table->date('next_scheduled_at')->nullable()->after('completed_at');
                $table->boolean('requires_approval')->default(false)->after('cost');
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->foreignId('rejected_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable()->after('rejected_by');
            }
        });

        Schema::table('audit_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_sessions', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('branch_id')->constrained('departments')->nullOnDelete();
                $table->text('notes')->nullable()->after('ends_at');
            }
        });

        Schema::table('disposals', function (Blueprint $table) {
            if (! Schema::hasColumn('disposals', 'notes')) {
                $table->text('notes')->nullable()->after('reason');
                $table->date('disposed_at')->nullable()->after('sale_value');
                $table->foreignId('rejected_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable()->after('rejected_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('disposals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['notes', 'disposed_at', 'rejection_reason']);
        });

        Schema::table('audit_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('notes');
        });

        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['recurrence', 'next_scheduled_at', 'requires_approval', 'approved_at', 'rejection_reason']);
        });

        Schema::table('asset_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_department_id');
            $table->dropConstrainedForeignId('from_room_id');
            $table->dropConstrainedForeignId('to_department_id');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn('rejection_reason');
        });

        Schema::table('handovers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['approved_at', 'rejection_reason', 'auto_maintenance_ticket_id']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('position');
        });

        Schema::table('asset_categories', function (Blueprint $table) {
            $table->dropColumn('use_global_depreciation');
        });
    }
};
