<?php

use Illuminate\Support\Facades\Schedule;

/*
| Вариант G: автозакрытие и автопубликация опросов. Чтобы планировщик работал,
| на сервере раз в минуту запускается `php artisan schedule:run` (cron),
| локально — `php artisan schedule:work`.
*/
Schedule::command('polls:process-schedule')
    ->everyMinute()
    ->withoutOverlapping();
