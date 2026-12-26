<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Actions;

use App\Domains\Accounts\AccountStatus;
use App\Domains\Accounts\Http\AuthLimits;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

final class LoginAction
{
    public function execute(string $identifier, #[\SensitiveParameter] string $password, bool $remember, string $ip): void
    {
        $key = AuthLimits::key('login.failure', $identifier.'|'.$ip);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            abort(429, '', ['Retry-After' => max(1, RateLimiter::availableIn($key))]);
        }
        $field = str_contains($identifier, '@') ? 'email' : 'username';
        if (! Auth::guard('web')->attempt([$field => $identifier, 'password' => $password, 'status' => AccountStatus::Active->value], $remember)) {
            RateLimiter::hit($key, 900);
            abort(401);
        }
        RateLimiter::clear($key);
    }
}
