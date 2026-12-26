<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

final class VerifyCsrf extends PreventRequestForgery
{
    protected function hasValidOrigin($request): bool
    {
        return ! $request->is('api/v1/auth/*') && parent::hasValidOrigin($request);
    }
}
