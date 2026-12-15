<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Выпуск, отзыв и проверка Bearer-токенов API.
 *
 * Открытое значение токена существует только в момент выпуска: администратору
 * оно показывается один раз, в БД сохраняется лишь SHA-256 хеш. Токен —
 * 64 hex-символа из random_bytes, поэтому подбор и радужные таблицы бессмысленны
 * и медленный хеш (bcrypt) не нужен, а поиск по уникальному индексу хеша — один запрос.
 */
class ApiTokenService
{
    /**
     * @return array{token: ApiToken, plain: string}
     */
    public function issue(string $name, User $author): array
    {
        $plain = bin2hex(random_bytes(32));

        $token = new ApiToken(['name' => $name]);
        $token->forceFill([
            'token_hash' => ApiToken::hash($plain),
            'created_by' => $author->id,
        ])->save();

        return ['token' => $token, 'plain' => $plain];
    }

    public function revoke(ApiToken $token): void
    {
        if ($token->isRevoked()) {
            return;
        }

        $token->forceFill(['revoked_at' => now()])->save();
    }

    /**
     * Действующий токен по открытому значению или null.
     */
    public function findActive(?string $plain): ?ApiToken
    {
        if ($plain === null || $plain === '') {
            return null;
        }

        return ApiToken::query()
            ->where('token_hash', ApiToken::hash($plain))
            ->whereNull('revoked_at')
            ->first();
    }

    /**
     * Отметка последнего использования — прямым UPDATE, без событий модели:
     * это служебное поле, а не действие администратора для журнала.
     */
    public function touch(ApiToken $token): void
    {
        ApiToken::query()->whereKey($token->id)->update(['last_used_at' => now()]);
    }

    /**
     * @return Collection<int, ApiToken>
     */
    public function list(): Collection
    {
        return ApiToken::query()->with('author')->orderByRaw('revoked_at IS NOT NULL')->latest('id')->get();
    }
}
