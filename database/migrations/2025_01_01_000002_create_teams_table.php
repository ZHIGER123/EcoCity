<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->text('description')->nullable();
            // Не более одного капитана в команде — уникальный FK (п. 11.1).
            $table->foreignId('captain_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_dissolved')->default(false);
            $table->timestamps();

            $table->index('is_dissolved');
            $table->index('name');
        });

        // Уникальность названия только среди нерасформированных команд, без учёта регистра
        // и с схлопнутыми пробелами (п. 6.3). MySQL не поддерживает частичные индексы,
        // поэтому: генерируемый столбец равен NULL у расформированных команд —
        // NULL в уникальном индексе допускает дубликаты.
        DB::statement(<<<'SQL'
            ALTER TABLE teams
            ADD COLUMN unique_name_ci VARCHAR(50)
                GENERATED ALWAYS AS (IF(is_dissolved, NULL, LOWER(REGEXP_REPLACE(name, '\\s+', ' ')))) STORED,
            ADD UNIQUE INDEX teams_unique_name_ci (unique_name_ci)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
