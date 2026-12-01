<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('type')->default('callback');
            $table->string('status')->default('new');
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('message')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name')->nullable();
            $table->string('product_sku', 100)->nullable();
            $table->string('variant_title')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('page_url', 1000)->nullable();
            $table->string('page_title')->nullable();
            $table->string('external_id')->nullable();
            $table->jsonb('extra_data')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'created_at']);
            $table->index(['site_id', 'status']);
            $table->index('customer_id');
            $table->index('manager_id');
            $table->index('converted_order_id');
            $table->index('phone');
            $table->index('external_id');
            $table->index('product_id');
            $table->index('product_variant_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');
            DB::statement('CREATE INDEX IF NOT EXISTS leads_name_trgm_gin_idx ON leads USING gin (name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS leads_phone_trgm_gin_idx ON leads USING gin (phone gin_trgm_ops);');
        }

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS leads_site_external_id_unique ON leads (site_id, external_id) WHERE external_id IS NOT NULL;');
            DB::statement('CREATE INDEX IF NOT EXISTS leads_site_lower_email_idx ON leads (site_id, LOWER(email)) WHERE email IS NOT NULL;');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS leads_site_lower_email_idx;');
            DB::statement('DROP INDEX IF EXISTS leads_site_external_id_unique;');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS leads_phone_trgm_gin_idx;');
            DB::statement('DROP INDEX IF EXISTS leads_name_trgm_gin_idx;');
        }

        Schema::dropIfExists('leads');
    }
};
