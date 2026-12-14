<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint $table) {
            // Статусы (п. 8.1): confirmed — «Подтверждена», waitlist — «В листе ожидания»,
            // cancelled_by_team — «Отменена командой», excluded_by_admin — «Исключена
            // администратором», cancelled_by_event — «Отменена в связи с отменой мероприятия»,
            // waitlist_expired — «Не подтверждена (лист ожидания истёк)».
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('confirmed');
            // Снимок размера команды на момент регистрации/изменения (п. 8.4 п. 6).
            $table->unsignedSmallInteger('team_size');
            // Порядок FIFO в листе ожидания.
            $table->timestamp('waitlisted_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status', 'waitlisted_at']);
            $table->index(['team_id', 'status']);
            $table->index('status');
        });

        DB::statement("ALTER TABLE event_registrations ADD CONSTRAINT event_registrations_status_check
            CHECK (status IN ('confirmed', 'waitlist', 'cancelled_by_team', 'excluded_by_admin',
                'cancelled_by_event', 'waitlist_expired'))");

        // Не более одной действующей регистрации команды на мероприятие (п. 8.1):
        // действующие — «Подтверждена» и «В листе ожидания»; у остальных флаг NULL.
        DB::statement(<<<'SQL'
            ALTER TABLE event_registrations
            ADD COLUMN active_flag TINYINT UNSIGNED
                GENERATED ALWAYS AS (IF(status IN ('confirmed', 'waitlist'), 1, NULL)) STORED,
            ADD UNIQUE INDEX event_registrations_one_active (team_id, event_id, active_flag)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
    }
};
