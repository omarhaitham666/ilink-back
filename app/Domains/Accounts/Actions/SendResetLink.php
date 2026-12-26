<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Actions;

use App\Domains\Accounts\AccountStatus;
use App\Domains\Accounts\Http\AuthLimits;
use App\Domains\Accounts\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

final class SendResetLink
{
    public function execute(string $email): void
    {
        $key = AuthLimits::key('forgot.email', $email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return;
        }
        if (! in_array(config('mail.default'), ['array', 'smtp'], true)) {
            return;
        }
        $url = config('accounts.frontend_url');
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null || parse_url($url, PHP_URL_USER) !== null) {
            return;
        }
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' && ! (app()->environment('local', 'testing') && parse_url($url, PHP_URL_SCHEME) === 'http' && in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))) {
            return;
        }
        Password::broker('users')->sendResetLink(['email' => $email, 'status' => AccountStatus::Active->value], function (User $user, #[\SensitiveParameter] string $token) use ($key): void {
            RateLimiter::hit($key, 3600);
            $user->notify(new ResetPassword($token));
        });
    }
}
