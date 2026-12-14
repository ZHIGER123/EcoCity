<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->dateTime('joined_at');
            // NULL = членство активно; при выходе/исключении запись не удаляется (п. 6.5).
            $table->dateTime('left_at')->nullable();
            // «Вышел сам», «Исключён капитаном», «Исключён администратором»,
            // «Заблокирован», «Команда расформирована».
            $table->string('leave_reason', 100)->nullable();
            $table->timestamps();

            $table->index(['team_id', 'left_at']);
            $table->index('joined_at');
        });

        // Причина окончания членства указывается только вместе с датой выхода.
        DB::statement('ALTER TABLE team_memberships ADD CONSTRAINT team_memberships_leave_reason_check
            CHECK (leave_reason IS NULL OR left_at IS NOT NULL)');

        // Не более одного активного членства у пользователя (п. 11.1):
        // генерируемый столбец равен 1 только при left_at IS NULL,
        // у завершённых записей NULL — в уникальном индексе дубликаты NULL допустимы.
        DB::statement(<<<'SQL'
            ALTER TABLE team_memberships
            ADD COLUMN active_flag TINYINT UNSIGNED
                GENERATED ALWAYS AS (IF(left_at IS NULL, 1, NULL)) STORED,
            ADD UNIQUE INDEX team_memberships_one_active (user_id, active_flag)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_memberships');
    }
};
