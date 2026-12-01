<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->enum('role', ['owner', 'manager', 'courier']);
            $table->string('system_name');
            $table->string('wipe_confirm_code_hash')->nullable();
            $table->string('telegram_user_id')->unique();
            $table->string('telegram_username')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->string('cloud_password_hash')->nullable();
            $table->timestamp('cloud_password_set_at')->nullable();
            $table->timestamps();

            $table->index('role');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
