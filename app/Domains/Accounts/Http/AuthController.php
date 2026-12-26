<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use App\Domains\Accounts\Actions\LoginAction;
use App\Domains\Accounts\Actions\RegisterUserAction;
use App\Domains\Accounts\Actions\ResetPasswordAction;
use App\Domains\Accounts\Actions\SendResetLink;
use App\Domains\Accounts\Username;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

use function Illuminate\Support\defer;

final class AuthController
{
    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $action->execute($request->validated('identifier'), $request->validated('password'), $request->validated('remember', false), (string) $request->ip());

        if (! $request->validated('remember', false) && $request->cookies->has(Auth::guard('web')->getRecallerName())) {
            Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
        }

        return $this->me($request);
    }

    public function forgot(ForgotPasswordRequest $request, SendResetLink $action): JsonResponse
    {
        $email = $request->validated('email');
        defer(fn () => $action->execute($email));

        return ApiResponse::success(['message' => 'If eligible, a reset link will be sent.'], 202);
    }

    public function reset(ResetPasswordRequest $request, ResetPasswordAction $action): Response
    {
        $action->execute($request->validated('email'), $request->validated('token'), $request->validated('password'));

        return response()->noContent();
    }

    public function csrf(): Response
    {
        return response()->noContent();
    }

    public function availability(UsernameRequest $request): JsonResponse
    {
        return ApiResponse::success(['available' => Username::available($request->validated('username'))]);
    }

    public function register(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        abort_if(Auth::guard('web')->check(), 409);
        $user = $action->execute($request->toDto());
        request()->attributes->set('account_created', true);
        try {
            Auth::guard('web')->login($user);
        } catch (\Throwable $e) {
            $request->session()->invalidate();
            throw $e;
        }

        return ApiResponse::success(['user' => (new UserResource($user))->resolve($request)], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(['user' => (new UserResource($request->user('web')))->resolve($request)]);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
