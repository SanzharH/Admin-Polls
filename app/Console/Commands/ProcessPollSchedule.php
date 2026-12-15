<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\PollScheduleService;
use Illuminate\Console\Command;

/**
 * Автозакрытие и автопубликация опросов по расписанию (вариант G).
 * Запускается планировщиком каждую минуту (routes/console.php).
 */
class ProcessPollSchedule extends Command
{
    /**
     * @var string
     */
    protected $signature = 'polls:process-schedule';

    /**
     * @var string
     */
    protected $description = 'Закрыть опросы с наступившей датой окончания и опубликовать черновики с автопубликацией';

    public function handle(PollScheduleService $schedule): int
    {
        $system = User::query()->where('role', UserRole::System)->first();
        if ($system === null) {
            $this->error('Нет пользователя с ролью system: от его имени выполняются действия по расписанию. Запустите php artisan db:seed --class=UserSeeder.');

            return self::FAILURE;
        }

        $result = $schedule->run($system);

        $this->info(sprintf('Закрыто опросов: %d%s', count($result['closed']), $this->ids($result['closed'])));
        $this->info(sprintf('Опубликовано опросов: %d%s', count($result['published']), $this->ids($result['published'])));
        foreach ($result['skipped'] as $pollId => $reason) {
            $this->warn("Опрос №{$pollId} не опубликован автоматически: {$reason}");
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $ids
     */
    private function ids(array $ids): string
    {
        return $ids === [] ? '' : ' (№ '.implode(', ', $ids).')';
    }
}
