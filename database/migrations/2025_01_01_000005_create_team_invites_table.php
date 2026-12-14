<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            // В БД только SHA-256 токена; сам токен показывается капитану один раз (п. 6.6).
            $table->char('token_hash', 64)->unique();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('used_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'created_at']);
        });

        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT team_invites_max_uses_check
            CHECK (max_uses > 0)');

        // Счётчик использований не может превысить лимит даже при гонке (п. 6.6).
        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT team_invites_used_count_check
            CHECK (used_count <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
    }
};
