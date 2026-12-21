<?php declare(strict_types=1);

namespace App\Actions;

use App\Models\User;

final class UserExists
{
    public function __invoke(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }
}
