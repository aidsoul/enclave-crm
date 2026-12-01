<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->onDelete('cascade');
            $table->string('external_id', 255)->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_blacklisted')->default(false)->index();
            $table->string('blacklist_reason')->nullable();
            $table->jsonb('tags')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'phone']);
            $table->index('site_id');
            $table->index('email');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');
            DB::statement('CREATE INDEX IF NOT EXISTS customers_name_trgm_gin_idx ON customers USING gin (name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS customers_phone_trgm_gin_idx ON customers USING gin (phone gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS customers_email_trgm_gin_idx ON customers USING gin (email gin_trgm_ops);');
        }

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS customers_site_external_id_unique ON customers (site_id, external_id) WHERE external_id IS NOT NULL;');
            DB::statement('CREATE INDEX IF NOT EXISTS customers_site_lower_email_idx ON customers (site_id, LOWER(email)) WHERE email IS NOT NULL;');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS customers_site_lower_email_idx;');
            DB::statement('DROP INDEX IF EXISTS customers_site_external_id_unique;');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS customers_email_trgm_gin_idx;');
            DB::statement('DROP INDEX IF EXISTS customers_phone_trgm_gin_idx;');
            DB::statement('DROP INDEX IF EXISTS customers_name_trgm_gin_idx;');
        }

        Schema::dropIfExists('customers');
    }
};
