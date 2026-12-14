<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            // Статусы: pending — «На рассмотрении», approved — «Одобрена», rejected — «Отклонена».
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->string('phone', 12);
            // individual — «Индивидуальное участие», team — «Участие в составе команды».
            $table->string('participation_format', 20);
            // Обязательное только при формате team; при индивидуальном не сохраняется (п. 4.2).
            $table->string('team_name', 50)->nullable();
            $table->foreignId('activity_direction_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // JSON: «Будние дни утром», «Будние дни вечером», «Выходные дни» — минимум один.
            $table->json('available_time');
            $table->string('comment', 1000)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('decided_at')->nullable();
            // Причина отклонения — не менее 10 символов (п. 5.4).
            $table->string('decision_comment', 1000)->nullable();
            // IP для rate limit и аудита.
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('email');
        });

        foreach ([
            'volunteer_applications_format_check' => "participation_format IN ('individual', 'team')",
            // Название команды есть только при командном формате, и наоборот (п. 4.2).
            'volunteer_applications_team_name_check' => "participation_format = 'individual' OR (participation_format = 'team' AND team_name IS NOT NULL)",
            'volunteer_applications_no_team_name_check' => "participation_format = 'team' OR (participation_format = 'individual' AND team_name IS NULL)",
            'volunteer_applications_status_check' => "status IN ('pending', 'approved', 'rejected')",
            'volunteer_applications_decided_check' => "status = 'pending' OR decided_at IS NOT NULL",
        ] as $name => $expression) {
            DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
