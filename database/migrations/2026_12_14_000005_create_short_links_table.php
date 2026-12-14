<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Короткие ссылки на прохождение опроса.
     */
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            // CASCADE: срабатывает только при физическом удалении опроса (в приложении его нет).
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            // Вариант 7: 12 символов [a-f0-9]. Уникален во всей системе, включая удалённые ссылки:
            // ссылка удаляется мягко, строка с кодом остаётся в таблице.
            $table->char('code', 12)->unique();
            $table->string('title', 64);
            $table->unsignedInteger('max_responses')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Удаление без возможности восстановления в интерфейсе, но код и название
            // сохраняются, чтобы в ответах было видно, по какой ссылке пришёл пользователь.
            $table->softDeletes();

            $table->index(['poll_id', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
