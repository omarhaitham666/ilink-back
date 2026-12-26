<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class RememberExpiry
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = Auth::guard('web')->getRecallerName();
        $value = $request->cookies->get($name);
        if (is_string($value) && (int) (explode('|', $value)[3] ?? 0) <= now()->timestamp) {
            $request->cookies->remove($name);
            Cookie::queue(Cookie::forget($name));
        }
        $response = $next($request);
        // The encrypted recaller carries a fourth segment for server-side expiry.
        $cookie = Cookie::queued($name);
        if ($cookie && $cookie->getValue() && $cookie->getExpiresTime() > now()->timestamp) {
            Cookie::queue($cookie->withValue($cookie->getValue().'|'.$cookie->getExpiresTime()));
        }

        return $response;
    }
}
