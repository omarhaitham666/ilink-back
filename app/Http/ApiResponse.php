<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiResponse
{
    /** @param array<array-key, mixed> $data */
    public static function success(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data], $status);
    }

    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*')) {
            return null;
        }

        $status = 500;

        if ($request->attributes->get('account_created')) {
            return response()->json(['success' => false, 'message' => 'Account created. Please sign in.', 'errors' => (object) []], 503);
        }
        $headers = [];
        $errors = [];
        if ($exception instanceof ValidationException) {
            $status = 422;
            foreach ($exception->errors() as $field => $messages) {
                $errors[$field] = $field === 'username' && in_array('Username unavailable.', $messages, true) ? ['Username unavailable.'] : ['Invalid value.'];
            }
        } elseif ($exception instanceof AuthenticationException) {
            $status = 401;
        } elseif ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            foreach ($exception->getHeaders() as $name => $value) {
                if (in_array(strtolower($name), ['allow', 'retry-after', 'x-ratelimit-limit', 'x-ratelimit-remaining', 'x-ratelimit-reset'], true)) {
                    $headers[$name] = $value;
                }
            }
        }

        return response()->json([
            'success' => false,
            'message' => match ($status) {
                409 => 'Review the current agreements or sign out before registering.',
                419 => 'CSRF token mismatch.',
                422 => 'Validation failed.',
                default => Response::$statusTexts[$status] ?? 'Request failed.'
            },
            'errors' => (object) $errors,
        ], $status, $headers);
    }
}
