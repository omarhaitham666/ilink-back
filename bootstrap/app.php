<?php

declare(strict_types=1);

use App\Domains\Accounts\Http\RememberExpiry;
use App\Domains\Accounts\Http\VerifyCsrf;
use App\Http\ApiResponse;
use App\Http\Middleware\RequestId;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(static fn (): ?string => null);
        $middleware->prepend(RequestId::class);
        $middleware->prependToPriorityList(AuthenticatesSessions::class, RememberExpiry::class);
        $middleware->web(replace: [PreventRequestForgery::class => VerifyCsrf::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(ApiResponse::render(...));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
