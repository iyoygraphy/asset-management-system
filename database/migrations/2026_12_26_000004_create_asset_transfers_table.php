<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('asset_transfers',function(Blueprint $table){$table->id();$table->string('number')->unique();$table->foreignId('from_branch_id')->constrained('branches');$table->foreignId('to_branch_id')->constrained('branches');$table->foreignId('to_room_id')->nullable()->constrained('rooms')->nullOnDelete();$table->string('status')->default('draft');$table->foreignId('created_by')->constrained('users');$table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();$table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();$table->text('notes')->nullable();$table->timestamp('dispatched_at')->nullable();$table->timestamp('received_at')->nullable();$table->timestamps();});
        Schema::create('asset_transfer_items',function(Blueprint $table){$table->foreignId('asset_transfer_id')->constrained('asset_transfers')->cascadeOnDelete();$table->foreignId('asset_id')->constrained('assets');$table->primary(['asset_transfer_id','asset_id']);});
    }
    public function down(): void { Schema::dropIfExists('asset_transfer_items');Schema::dropIfExists('asset_transfers'); }
};
