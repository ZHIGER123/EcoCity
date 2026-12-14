<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_join_requests', function (Blueprint $table) {
            // Статусы (п. 6.4): pending — «На рассмотрении», approved — «Одобрена»,
            // rejected — «Отклонена», withdrawn — «Отозвана», annulled — «Аннулирована».
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('decided_at')->nullable();
            // Комментарий капитана при одобрении/отклонении (необязательный).
            $table->string('decision_comment', 500)->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        DB::statement("ALTER TABLE team_join_requests ADD CONSTRAINT team_join_requests_status_check
            CHECK (status IN ('pending', 'approved', 'rejected', 'withdrawn', 'annulled'))");

        // У необработанной заявки решения быть не может.
        DB::statement("ALTER TABLE team_join_requests ADD CONSTRAINT team_join_requests_decided_check
            CHECK (status = 'pending' OR decided_at IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('team_join_requests');
    }
};
