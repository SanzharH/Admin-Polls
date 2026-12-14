<?php

namespace Database\Seeders;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use App\Services\ShortLinkService;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные короткие ссылки: по одной основной на каждый опубликованный
 * или закрытый опрос и несколько ссылок в разных состояниях для первого опроса.
 * Коды генерируются тем же сервисом, что и в админке (случайно при каждом сидировании).
 */
class ShortLinkSeeder extends Seeder
{
    public function run(ShortLinkService $links): void
    {
        $admin = User::where('login', 'admin')->first();
        $polls = Poll::whereIn('status', [PollStatus::Published, PollStatus::Closed])->orderBy('id')->get();

        foreach ($polls as $poll) {
            $links->create($poll, ['title' => 'Основная ссылка', 'max_responses' => null, 'expires_at' => null], $admin);
        }

        $first = $polls->first();
        if ($first === null) {
            return;
        }

        $links->create($first, ['title' => 'Группа ИС-21 (лимит 25)', 'max_responses' => 25, 'expires_at' => now()->addMonth()], $admin);

        $inactive = $links->create($first, ['title' => 'Старая рассылка', 'max_responses' => null, 'expires_at' => null], $admin);
        $links->setActive($inactive, false);

        // Истёкший срок через форму задать нельзя, поэтому дата выставляется напрямую.
        $expired = $links->create($first, ['title' => 'Неделя первокурсника', 'max_responses' => null, 'expires_at' => now()->addDay()], $admin);
        $expired->forceFill(['expires_at' => now()->subDay()])->save();
    }
}
