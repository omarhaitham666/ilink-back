<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

final class Username
{
    public const RULES = ['bail', 'required', 'string', 'min:3', 'max:30', 'regex:/\\A(?![0-9]+\\z)(?!\\.)(?!.*\\.\\.)(?!.*\\.\\z)[a-z0-9._]+\\z/'];

    public static function available(string $name): bool
    {
        return ! in_array($name, config('accounts.reserved'), true) && ! User::withTrashed()->where('username', $name)->exists();
    }
}
