<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Варианты ответа для вопросов типов single и multiple.
     */
    public function up(): void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            // CASCADE: вариант не существует без вопроса.
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('text', 128);
            $table->unsignedTinyInteger('position');
            $table->timestamps();

            // Колляция utf8mb4_unicode_ci регистронезависима:
            // «Да» и «да» в одном вопросе — дубликат на уровне БД.
            $table->unique(['question_id', 'text']);
            $table->index(['question_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
