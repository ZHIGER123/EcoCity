<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_directions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // Изображение-заглушка направления (п. 7.2: своя заглушка для каждого направления).
            $table->string('placeholder_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_directions');
    }
};
