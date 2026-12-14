<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Сотрудник админ-панели.
 *
 * role не входит в fillable: роль задаётся только сидером/кодом, а не данными формы.
 */
#[Fillable(['name', 'login', 'password'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * Функция «Запомнить меня» не используется, столбца remember_token нет.
     */
    protected $rememberTokenName = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isAnalyst(): bool
    {
        return $this->role === UserRole::Analyst;
    }

    public function isSystem(): bool
    {
        return $this->role === UserRole::System;
    }
}
