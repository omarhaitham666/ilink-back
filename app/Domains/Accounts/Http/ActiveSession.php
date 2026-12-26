<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use App\Domains\Accounts\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class ActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        if (! $user || $user->trashed() || $user->status !== AccountStatus::Active) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(401);
        }

        return $next($request);
    }
}
