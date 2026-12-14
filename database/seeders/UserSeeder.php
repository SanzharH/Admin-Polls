<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Учётные записи сотрудников. Пароли хранятся только хешем (cast 'hashed' в модели User).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createUser('Администратор', 'admin', 'toor', UserRole::Admin);
        $this->createUser('Аналитик', 'analyst', 'an@lyst-2026', UserRole::Analyst);

        // Служебная запись для действий планировщика (вариант 7, G).
        // Пароль случайный и нигде не сохраняется, вход под ней запрещён по роли.
        $this->createUser('system', 'system', Str::random(64), UserRole::System);
    }

    private function createUser(string $name, string $login, string $password, UserRole $role): void
    {
        $user = new User([
            'name' => $name,
            'login' => $login,
            'password' => Hash::make($password),
        ]);
        $user->role = $role;
        $user->save();
    }
}
