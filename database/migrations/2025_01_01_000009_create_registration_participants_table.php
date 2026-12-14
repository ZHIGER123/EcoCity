<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_participants', function (Blueprint $table) {
            // Снимок состава подтверждённой регистрации (п. 8.5).
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Дата вступления в команду в момент фиксации снимка.
            $table->dateTime('joined_team_at')->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('attendance_marks', function (Blueprint $table) {
            // Отметка присутствия по участнику снимка (п. 8.6): один участник — одна отметка.
            $table->id();
            $table->foreignId('registration_participant_id')
                ->unique()
                ->constrained('registration_participants')
                ->cascadeOnDelete();
            $table->boolean('present');
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('marked_at')->useCurrent();
            $table->timestamps();

            $table->index('present');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_marks');
        Schema::dropIfExists('registration_participants');
    }
};
