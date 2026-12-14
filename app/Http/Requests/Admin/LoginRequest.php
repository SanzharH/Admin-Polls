<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Вход в админ-панель с защитой от перебора паролей:
 * после 5 неудачных попыток для пары «логин + IP» вход блокируется на 60 секунд.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Проверяет логин и пароль. Служебная учётная запись system войти не может.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'login' => $this->string('login')->toString(),
            'password' => $this->string('password')->toString(),
        ];

        $isAuthenticated = Auth::attemptWhen(
            $credentials,
            fn (User $user): bool => $user->isAdmin() || $user->isAnalyst(),
        );

        if (! $isAuthenticated) {
            RateLimiter::hit($this->throttleKey(), $this->decaySeconds());

            // Пятая неудачная попытка сразу показывает таймер блокировки.
            $this->ensureIsNotRateLimited();

            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        // Успешный вход сбрасывает счётчик неудачных попыток.
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $this->maxAttempts())) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        // Для обратного отсчёта на форме.
        $this->session()->flash('lockout_seconds', $seconds);

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => $seconds]),
        ]);
    }

    /**
     * Ключ блокировки — пара «логин + IP».
     */
    public function throttleKey(): string
    {
        return 'admin-login|'.Str::lower(trim($this->string('login')->toString())).'|'.$this->ip();
    }

    private function maxAttempts(): int
    {
        return (int) config('polls.login.max_attempts');
    }

    private function decaySeconds(): int
    {
        return (int) config('polls.login.decay_seconds');
    }
}
