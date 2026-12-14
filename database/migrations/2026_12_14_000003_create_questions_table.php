<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Вопросы опроса.
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // CASCADE: вопрос не существует без опроса. Опросы удаляются мягко,
            // поэтому каскад срабатывает только при физическом удалении опроса.
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            // single | multiple | scale | text
            $table->string('type', 16);
            $table->string('text');
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('position');
            // multiple: 1 <= min_choices <= max_choices <= количество вариантов
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            // scale: N = 5 или 10
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->timestamps();

            $table->index(['poll_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
