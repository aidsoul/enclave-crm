<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->string('action_type');
            $table->string('field_name')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at');

            $table->index(['order_id', 'created_at'], 'action_logs_order_id_created_at_index');
            $table->index('lead_id');
            $table->index('target_user_id');
            $table->index('customer_id');
            $table->index('site_id');
            $table->index(['actor_id', 'created_at']);
            $table->index(['action_type', 'created_at'], 'action_logs_action_type_created_at_index');
            $table->index('created_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE action_logs ADD CONSTRAINT action_logs_action_type_check CHECK (action_type::text = ANY (ARRAY['create'::text, 'update'::text, 'delete'::text, 'status_change'::text, 'assign'::text, 'panic'::text, 'auth'::text, 'export'::text]))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('action_logs');
    }
};
