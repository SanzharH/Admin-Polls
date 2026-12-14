<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Переходы по коротким ссылкам (открытия страницы опроса).
     */
    public function up(): void
    {
        Schema::create('link_visits', function (Blueprint $table) {
            $table->id();
            // CASCADE: ссылки удаляются мягко, поэтому статистика переходов сохраняется.
            $table->foreignId('short_link_id')->constrained('short_links')->cascadeOnDelete();
            // Идентификатор браузера из подписанной cookie: повторные открытия
            // тем же браузером в течение 30 минут не учитываются.
            $table->char('visitor_id', 36);
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('visited_at');

            $table->index(['short_link_id', 'visitor_id', 'visited_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('link_visits');
    }
};
