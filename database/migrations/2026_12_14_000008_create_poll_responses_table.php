<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Прохождения опроса (одна строка — одно завершённое прохождение).
     */
    public function up(): void
    {
        Schema::create('poll_responses', function (Blueprint $table) {
            $table->id();
            // RESTRICT: опрос с ответами нельзя удалить физически — ответы не должны теряться.
            // В приложении опросы удаляются мягко, их ответы остаются доступны для просмотра.
            $table->foreignId('poll_id')->constrained('polls')->restrictOnDelete();
            // RESTRICT: ссылки удаляются мягко, физически удалить ссылку с ответами нельзя.
            $table->foreignId('short_link_id')->constrained('short_links')->restrictOnDelete();
            // Одноразовый токен формы: уникальный индекс не даст сохранить одну форму дважды.
            $table->foreignId('form_token_id')->unique()->constrained('form_tokens')->restrictOnDelete();
            $table->char('visitor_id', 36);
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            // Все даты — в UTC.
            $table->dateTime('started_at');
            $table->dateTime('submitted_at');
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->timestamps();

            $table->index(['poll_id', 'is_excluded', 'submitted_at']);
            $table->index(['poll_id', 'submitted_at']);
            $table->index(['short_link_id', 'is_excluded']);
            $table->index(['poll_id', 'is_suspicious']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poll_responses');
    }
};
