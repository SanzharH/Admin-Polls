<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ответы на отдельные вопросы.
     *
     * single / scale / text — одна строка на вопрос, multiple — по строке на каждый выбранный вариант.
     * question_text и option_text — снимок текстов на момент прохождения:
     * после правки вопроса в ответах и CSV виден именно тот текст, который видел пользователь.
     * Пропущенный необязательный вопрос строк не имеет.
     */
    public function up(): void
    {
        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            // CASCADE: ответ на вопрос — часть прохождения.
            $table->foreignId('poll_response_id')->constrained('poll_responses')->cascadeOnDelete();
            // RESTRICT: вопрос и вариант с ответами удалить нельзя (удаление разрешено только в черновике).
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained('question_options')->restrictOnDelete();
            $table->string('question_text');
            $table->string('option_text', 128)->nullable();
            $table->unsignedTinyInteger('scale_value')->nullable();
            $table->string('text_value', 500)->nullable();

            $table->index(['question_id', 'question_option_id']);
            $table->index(['question_id', 'scale_value']);
            $table->index(['poll_response_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};
