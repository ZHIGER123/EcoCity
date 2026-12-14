<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            // Статусы (п. 7.5): draft — «Черновик», registration_open — «Регистрация открыта»,
            // registration_closed — «Регистрация закрыта», completed — «Завершено»,
            // cancelled — «Отменено». Допустимые переходы проверяет EventStatus.
            $table->id();
            $table->foreignId('activity_direction_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('address', 255);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->unsignedInteger('max_participants');
            $table->string('status', 30)->default('draft');
            // Обязательна только для статуса «Отменено», не менее 10 символов (п. 7.1).
            $table->text('cancel_reason')->nullable();
            // WebP-версии изображения: превью 400×225 и полноразмерная 1200×675 (п. 7.2).
            $table->string('image_preview_path')->nullable();
            $table->string('image_full_path')->nullable();
            // Оптимистическая блокировка (п. 7.6): растёт при каждом сохранении.
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('status');
            $table->index('starts_at');
            $table->index('title');
            $table->index('address');
        });

        foreach ([
            'events_max_participants_check' => 'max_participants > 0',
            'events_time_order_check' => 'ends_at > starts_at',
            // Не более 12 часов длительности (п. 7.1).
            'events_max_duration_check' => 'TIMESTAMPDIFF(MINUTE, starts_at, ends_at) <= 720',
            'events_registration_window_check' => 'registration_ends_at >= registration_starts_at',
            'events_registration_before_start_check' => 'registration_ends_at <= starts_at',
            // Причина обязательна только для «Отменено», минимум 10 символов (п. 7.1).
            'events_cancel_reason_required_check' => "status <> 'cancelled' OR (cancel_reason IS NOT NULL AND CHAR_LENGTH(cancel_reason) >= 10)",
        ] as $name => $expression) {
            DB::statement("ALTER TABLE events ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
