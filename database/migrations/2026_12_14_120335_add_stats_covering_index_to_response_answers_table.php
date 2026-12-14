<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Покрывающий индекс для статистики.
     *
     * Запросы статистики идут от прохождений опроса (poll_responses) к их ответам.
     * Прежний индекс (poll_response_id, question_id) находил строки ответов, но за
     * question_option_id и scale_value MySQL обращался к самой таблице — на 50 000
     * прохождений это сотни тысяч случайных чтений. Новый индекс содержит все нужные
     * поля, и COUNT/GROUP BY выполняются только по индексу. Префикс (poll_response_id,
     * question_id) сохраняется, поэтому старый индекс больше не нужен.
     */
    public function up(): void
    {
        Schema::table('response_answers', function (Blueprint $table) {
            $table->index(['poll_response_id', 'question_id', 'question_option_id', 'scale_value'], 'response_answers_stats_index');
            $table->dropIndex(['poll_response_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::table('response_answers', function (Blueprint $table) {
            $table->index(['poll_response_id', 'question_id']);
            $table->dropIndex('response_answers_stats_index');
        });
    }
};
