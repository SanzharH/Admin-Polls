<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Одноразовые токены формы прохождения.
     *
     * Сервер фиксирует момент выдачи формы (issued_at), не доверяя клиенту,
     * а used_at защищает от повторной отправки той же формы.
     */
    public function up(): void
    {
        Schema::create('form_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('short_link_id')->constrained('short_links')->cascadeOnDelete();
            $table->char('token', 64)->unique();
            $table->char('visitor_id', 36);
            $table->dateTime('issued_at');
            $table->dateTime('used_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_tokens');
    }
};
