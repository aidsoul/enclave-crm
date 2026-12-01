<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->index('order_id');
            $table->string('type')->default('courier');
            $table->string('city', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('courier_comment')->nullable();
            $table->string('photo_proof_path')->nullable();
            $table->json('photo_proof_paths')->nullable();
            $table->timestamp('photo_proof_at')->nullable();
            $table->string('signature_path')->nullable();
            $table->timestamp('signature_at')->nullable();
            $table->text('pickup_point')->nullable();
            $table->decimal('delivery_cost', 10, 2)->default(0);
            $table->decimal('delivery_price', 10, 2)->default(0);
            $table->date('delivery_date')->nullable();
            $table->string('delivery_slot', 50)->nullable();
            $table->text('delivery_address')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'type'], 'deliveries_order_id_type_index');
            $table->index('delivery_date');
            $table->index(['user_id', 'delivery_date'], 'deliveries_user_id_delivery_date_index');
            $table->index('city');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_type_check CHECK (type::text = ANY (ARRAY['courier'::text, 'pickup'::text]))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
