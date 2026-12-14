<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Email приводится к нижнему регистру приложением; индекс добивает CI-уникальность.
            $table->string('email')->unique();
            // Нормализованный формат +7XXXXXXXXXX (ровно 12 символов).
            $table->string('phone', 12)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // Роль задаётся только из кода/сидера: никогда не приходит из запроса (п. 3.5).
            $table->string('role', 20)->default('volunteer');
            $table->boolean('is_blocked')->default(false);
            $table->string('block_reason')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        foreach ([
            'users_role_check' => "role IN ('admin', 'volunteer')",
            'users_phone_format_check' => "phone REGEXP '^\\\\+7[0-9]{10}$'",
        ] as $name => $expression) {
            DB::statement("ALTER TABLE users ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
