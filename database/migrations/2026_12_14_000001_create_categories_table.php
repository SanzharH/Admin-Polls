<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Категории опросов.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            // Генерируемый столбец: «Спорт» и « спорт » дают одно значение,
            // поэтому уникальность без учёта регистра и пробелов гарантирует сама БД.
            $table->string('title_normalized')
                ->storedAs('lower(trim(`title`))')
                ->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
