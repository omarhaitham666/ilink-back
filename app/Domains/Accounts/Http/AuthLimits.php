<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class AuthLimits
{
    public static function key(string $operation, string $value): string
    {
        return 'accounts:'.$operation.':'.hash_hmac('sha256', $value, config('app.key'));
    }

    private function count(string $key, int $max, int $seconds): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            abort(429, '', ['Retry-After' => max(1, RateLimiter::availableIn($key))]);
        }
        RateLimiter::hit($key, $seconds);
    }

    public function handle(Request $request, Closure $next, string $op): Response
    {
        [$ip, $seconds, $session] = match ($op) {
            'username' => [120, 60, 30],
            'register' => [30, 600, 5],
            'login' => [60, 900, 0],
            'forgot' => [20, 3600, 0],
            'reset' => [30, 900, 0],
        };
        $this->count(self::key($op.'.ip', (string) $request->ip()), $ip, $seconds);
        if ($session) {
            $this->count(self::key($op.'.session', $request->session()->getId()), $session, $seconds);
        }
        if ($op === 'reset' && is_string($request->input('token'))) {
            $this->count(self::key('reset.token', $request->input('token')), 5, 900);
        }

        return $next($request);
    }
}
