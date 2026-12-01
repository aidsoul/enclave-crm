<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->onDelete('cascade');
            $table->string('external_id', 255)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_price', 10, 2);
            $table->decimal('purchase_price', 10, 2);
            $table->enum('status', ['created', 'accepted', 'assigned', 'at_warehouse', 'cancelled', 'completed'])->default('created');
            $table->boolean('is_edited')->default(false);
            $table->boolean('is_valuable')->default(false);
            $table->boolean('has_unread_driver_message')->default(false);
            $table->boolean('has_unread_manager_message')->default(false);
            $table->unsignedInteger('unread_driver_messages_count')->default(0);
            $table->unsignedInteger('unread_manager_messages_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->jsonb('extra_data')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'created_at']);
            $table->index(['site_id', 'external_id']);
            $table->index(['manager_id', 'created_at']);
            $table->index(['manager_id', 'status'], 'orders_manager_id_status_index');
            $table->index(['courier_id', 'status']);
            $table->index(['customer_id', 'status'], 'orders_customer_id_status_index');
            $table->index('status');
            $table->index(['created_at', 'status'], 'orders_created_at_status_index');
            $table->index('updated_at');
            $table->index('is_valuable');
            $table->index(['has_unread_driver_message', 'last_message_at']);
            $table->index(['has_unread_manager_message', 'last_message_at']);
            $table->index('unread_driver_messages_count');
            $table->index('unread_manager_messages_count');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');
            DB::statement('CREATE INDEX IF NOT EXISTS orders_external_id_trgm_gin_idx ON orders USING gin (external_id gin_trgm_ops);');
            DB::statement("CREATE INDEX IF NOT EXISTS orders_active_flow_index ON orders (status, updated_at DESC) WHERE status NOT IN ('completed', 'cancelled')");
            DB::statement('CREATE INDEX IF NOT EXISTS orders_created_at_date_idx ON orders ((created_at::date))');
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS orders_site_external_id_active_unique ON orders (site_id, external_id) WHERE external_id IS NOT NULL AND status != 'completed';");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS orders_site_external_id_active_unique;');
            DB::statement('DROP INDEX IF EXISTS orders_created_at_date_idx;');
            DB::statement('DROP INDEX IF EXISTS orders_active_flow_index;');
            DB::statement('DROP INDEX IF EXISTS orders_external_id_trgm_gin_idx;');
        }

        Schema::dropIfExists('orders');
    }
};
