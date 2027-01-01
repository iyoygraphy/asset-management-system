<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); $table->string('code', 32)->unique(); $table->string('name'); $table->string('address')->nullable();
            $table->string('pic_name')->nullable(); $table->string('phone')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id(); $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); $table->string('code', 32)->nullable();
            $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('buildings', function (Blueprint $table) {
            $table->id(); $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->timestamps();
        });
        Schema::create('rooms', function (Blueprint $table) {
            $table->id(); $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); $table->foreignId('building_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 32)->nullable(); $table->string('name'); $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id(); $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('employee_no')->nullable()->unique(); $table->string('name');
            $table->string('email')->nullable(); $table->string('phone')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('branch_id')->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
        });
        Schema::create('vendors', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('contact_name')->nullable(); $table->string('email')->nullable();
            $table->string('phone')->nullable(); $table->text('address')->nullable(); $table->timestamps();
        });
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id(); $table->string('code', 32)->unique(); $table->string('name'); $table->text('description')->nullable();
            $table->string('depreciation_method')->default('straight_line'); $table->unsignedInteger('useful_life_months')->default(60);
            $table->decimal('salvage_value', 15, 2)->default(0); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('brands', function (Blueprint $table) { $table->id(); $table->string('name')->unique(); $table->timestamps(); });
        Schema::create('asset_models', function (Blueprint $table) {
            $table->id(); $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete(); $table->string('name'); $table->timestamps();
        });
        Schema::create('asset_statuses', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('key')->unique(); $table->string('color', 24)->default('secondary');
            $table->string('behavior')->default('available'); $table->boolean('is_terminal')->default(false); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('assets', function (Blueprint $table) {
            $table->id(); $table->string('asset_tag')->unique(); $table->string('name'); $table->string('serial_number')->nullable()->index();
            $table->string('barcode')->nullable()->index(); $table->foreignId('category_id')->constrained('asset_categories');
            $table->foreignId('status_id')->constrained('asset_statuses'); $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('model_id')->nullable()->constrained('asset_models')->nullOnDelete();
            $table->string('invoice_number')->nullable(); $table->date('purchase_date')->nullable(); $table->decimal('purchase_cost', 15, 2)->default(0);
            $table->date('warranty_until')->nullable()->index(); $table->string('photo_path')->nullable(); $table->json('specifications')->nullable();
            $table->text('notes')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->softDeletes();
            $table->index(['category_id', 'status_id', 'branch_id']);
        });
        Schema::create('asset_custom_fields', function (Blueprint $table) {
            $table->id(); $table->foreignId('category_id')->constrained('asset_categories')->cascadeOnDelete(); $table->string('name'); $table->string('key');
            $table->string('type')->default('text'); $table->json('options')->nullable(); $table->boolean('is_required')->default(false); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('user_asset_category_scopes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('asset_category_id')->constrained('asset_categories')->cascadeOnDelete();
            $table->primary(['user_id','asset_category_id']);
        });
        Schema::create('asset_attachments', function (Blueprint $table) {
            $table->id(); $table->foreignId('asset_id')->constrained()->cascadeOnDelete(); $table->string('label'); $table->string('path');
            $table->string('mime_type')->nullable(); $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('asset_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('asset_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type'); $table->string('summary'); $table->json('payload')->nullable(); $table->timestamps(); $table->index(['asset_id', 'created_at']);
        });
        Schema::create('handovers', function (Blueprint $table) {
            $table->id(); $table->string('number')->unique(); $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('created_by')->constrained('users');
            $table->string('type')->default('checkout'); $table->string('status')->default('completed'); $table->date('due_back_at')->nullable();
            $table->string('condition_before')->nullable(); $table->string('condition_after')->nullable(); $table->string('signature_path')->nullable();
            $table->string('evidence_path')->nullable(); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('handover_assets', function (Blueprint $table) {
            $table->id(); $table->foreignId('handover_id')->constrained()->cascadeOnDelete(); $table->foreignId('asset_id')->constrained();
            $table->timestamps(); $table->unique(['handover_id', 'asset_id']);
        });
        Schema::create('maintenance_tickets', function (Blueprint $table) {
            $table->id(); $table->string('number')->unique(); $table->foreignId('asset_id')->constrained(); $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('corrective'); $table->string('status')->default('open'); $table->string('title'); $table->text('description')->nullable();
            $table->date('scheduled_at')->nullable(); $table->date('started_at')->nullable(); $table->date('completed_at')->nullable(); $table->decimal('cost', 15, 2)->default(0);
            $table->string('receipt_path')->nullable(); $table->foreignId('created_by')->constrained('users'); $table->timestamps();
        });
        Schema::create('audit_sessions', function (Blueprint $table) {
            $table->id(); $table->string('number')->unique(); $table->string('name'); $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete();
            $table->string('status')->default('in_progress'); $table->date('starts_at')->nullable(); $table->date('ends_at')->nullable();
            $table->foreignId('created_by')->constrained('users'); $table->timestamps();
        });
        Schema::create('audit_results', function (Blueprint $table) {
            $table->id(); $table->foreignId('audit_session_id')->constrained()->cascadeOnDelete(); $table->foreignId('asset_id')->constrained();
            $table->string('result')->default('verified'); $table->string('observed_location')->nullable(); $table->text('notes')->nullable(); $table->string('photo_path')->nullable();
            $table->foreignId('checked_by')->constrained('users'); $table->timestamps(); $table->unique(['audit_session_id', 'asset_id']);
        });
        Schema::create('disposals', function (Blueprint $table) {
            $table->id(); $table->string('number')->unique(); $table->foreignId('asset_id')->constrained(); $table->string('reason');
            $table->decimal('sale_value', 15, 2)->default(0); $table->string('status')->default('pending'); $table->string('document_path')->nullable();
            $table->foreignId('requested_by')->constrained('users'); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('app_settings', function (Blueprint $table) { $table->string('key')->primary(); $table->longText('value')->nullable(); $table->timestamps(); });
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id(); $table->string('event_key')->unique(); $table->string('label'); $table->unsignedInteger('days_before')->default(30); $table->boolean('email_enabled')->default(false);
            $table->boolean('dashboard_enabled')->default(true); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('asset_tag_sequences', function (Blueprint $table) { $table->string('scope')->primary(); $table->unsignedBigInteger('last_value')->default(0); $table->timestamps(); });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_tag_sequences'); Schema::dropIfExists('alert_rules'); Schema::dropIfExists('app_settings');
        Schema::dropIfExists('disposals'); Schema::dropIfExists('audit_results'); Schema::dropIfExists('audit_sessions');
        Schema::dropIfExists('maintenance_tickets'); Schema::dropIfExists('handover_assets'); Schema::dropIfExists('handovers');
        Schema::dropIfExists('asset_events'); Schema::dropIfExists('asset_attachments'); Schema::dropIfExists('user_asset_category_scopes'); Schema::dropIfExists('asset_custom_fields'); Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_statuses'); Schema::dropIfExists('asset_models'); Schema::dropIfExists('brands'); Schema::dropIfExists('asset_categories');
        Schema::table('users', function (Blueprint $table) { $table->dropConstrainedForeignId('room_id'); $table->dropConstrainedForeignId('department_id'); $table->dropConstrainedForeignId('branch_id'); });
        Schema::dropIfExists('vendors'); Schema::dropIfExists('employees'); Schema::dropIfExists('rooms'); Schema::dropIfExists('buildings'); Schema::dropIfExists('departments'); Schema::dropIfExists('branches');
    }
};
