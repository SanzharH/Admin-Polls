<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Опрос по ссылке нельзя пройти. Отображается участнику отдельной страницей
 * с нужным HTTP-кодом (404, 410, 403 или 200 для «вы уже прошли»).
 */
class PollUnavailableException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $title,
        public readonly ?string $details = null,
    ) {
        parent::__construct($title);
    }

    public static function notFound(): self
    {
        return new self(404, 'Опрос не найден', 'Проверьте адрес ссылки.');
    }

    public static function gone(): self
    {
        return new self(410, 'Опрос больше не доступен');
    }

    public static function invalidLink(): self
    {
        return new self(403, 'Ссылка недействительна');
    }

    public static function notRunning(?string $details = null): self
    {
        return new self(403, 'Опрос не проводится', $details);
    }

    public static function limitReached(): self
    {
        return new self(403, 'Лимит прохождений исчерпан');
    }

    public static function alreadyPassed(): self
    {
        return new self(200, 'Вы уже прошли этот опрос', 'Спасибо! Повторно пройти опрос по этой ссылке нельзя.');
    }

    /**
     * Это ожидаемая ситуация, а не ошибка приложения: в лог не пишется.
     */
    public function report(): void {}

    public function render(Request $request): Response
    {
        return response()->view('public.message', [
            'title' => $this->title,
            'details' => $this->details,
        ], $this->status);
    }
}
