<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->string('type');
            $table->decimal('value', 10, 2);
            $table->string('code')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE order_discounts ADD CONSTRAINT order_discounts_type_check CHECK (type::text = ANY (ARRAY['percentage'::text, 'fixed'::text, 'coupon'::text]))");
        }

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_product_id')->nullable();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('external_variant_id')->nullable();
            $table->string('name');
            $table->string('variant_title')->nullable();
            $table->string('sku', 100)->nullable();
            $table->integer('qty');
            $table->decimal('price', 10, 2);
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->timestamps();

            $table->index('order_id');
            $table->index('product_id');
            $table->index('external_product_id');
            $table->index('external_variant_id');
            $table->index('sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_discounts');
    }
};
