<?php

declare(strict_types=1);

use App\Domains\Accounts\Http\ActiveSession;
use App\Domains\Accounts\Http\AuthController;
use App\Domains\Accounts\Http\AuthLimits;
use App\Domains\Accounts\Http\RememberExpiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn (): JsonResponse => response()->json(['status' => 'ok']));

Route::middleware(['web', RememberExpiry::class])->prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::get('csrf', 'csrf');
    Route::post('login', 'login')->middleware(AuthLimits::class.':login');
    Route::post('forgot-password', 'forgot')->middleware(AuthLimits::class.':forgot');
    Route::post('reset-password', 'reset')->middleware(AuthLimits::class.':reset');
    Route::get('username-availability', 'availability')->middleware(AuthLimits::class.':username');
    Route::post('register', 'register')->middleware(AuthLimits::class.':register');
    Route::middleware(['auth.session', ActiveSession::class])->group(function (): void {
        Route::get('me', 'me');
        Route::post('logout', 'logout');
    });
});
