<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use RuntimeException;
use Tests\TestCase;

final class ApiFoundationTest extends TestCase
{
    public function test_success_has_a_server_generated_request_id(): void
    {
        Route::get('/api/v1/sample', fn (): JsonResponse => ApiResponse::success(['value' => 7], 201));
        $response = $this->get('/api/v1/sample', ['X-Request-ID' => 'untrusted']);
        $response->assertCreated()->assertExactJson(['success' => true, 'data' => ['value' => 7]]);
        $id = $response->headers->get('X-Request-ID');
        $this->assertTrue(Str::isUuid($id));
        $health = $this->get('/api/v1/health')->assertHeader('X-Request-ID');
        $this->assertNotSame($id, $health->headers->get('X-Request-ID'));
    }

    public function test_invalid_input_returns_422_without_interpolated_values(): void
    {
        Route::post('/api/v1/sample', function (Request $request): JsonResponse {
            return ApiResponse::success($request->validate(['size' => 'integer'], ['size.integer' => 'unsafe :input']));
        });
        $this->post('/api/v1/sample', ['size' => 'private-value'])
            ->assertUnprocessable()->assertHeader('X-Request-ID')
            ->assertExactJson(['success' => false, 'message' => 'Validation failed.', 'errors' => ['size' => ['Invalid value.']]]);
    }

    public function test_unknown_version_returns_404_without_echoing_path(): void
    {
        $this->get('/api/v2/private-value')->assertNotFound()->assertHeader('X-Request-ID')
            ->assertExactJson(['success' => false, 'message' => 'Not Found', 'errors' => []]);
    }

    public function test_wrong_method_returns_405_with_allowed_methods(): void
    {
        $this->post('/api/v1/health')->assertStatus(405)->assertHeader('Allow')->assertJsonPath('success', false);
    }

    public function test_rate_limit_returns_429_and_preserves_retry_header(): void
    {
        Route::get('/api/v1/sample', fn (): never => abort(429, 'private-value', ['Retry-After' => '30', 'X-Secret' => 'private-value']));
        $this->get('/api/v1/sample')->assertStatus(429)->assertHeader('Retry-After', '30')
            ->assertHeaderMissing('X-Secret')->assertJsonPath('message', 'Too Many Requests');
    }

    public function test_500_and_logs_hide_sensitive_values_even_in_debug_mode(): void
    {
        config(['app.debug' => true, 'logging.default' => 'stack', 'logging.channels.stack.channels' => ['daily']]);
        $handler = new TestHandler;
        Log::channel('stack')->getLogger()->setHandlers([$handler]);
        Route::get('/api/v1/sample', function (): never {
            Log::warning('private-value', ['nested' => ['password' => 'private-value']]);
            throw new RuntimeException('private-value');
        });

        $response = $this->get('/api/v1/sample?token=private-value');
        $response->assertStatus(500)->assertExactJson(['success' => false, 'message' => 'Internal Server Error', 'errors' => []]);
        $records = $handler->getRecords();
        $this->assertCount(2, $records);
        foreach ($records as $record) {
            $this->assertSame($response->headers->get('X-Request-ID'), $record->context['request_id']);
            $this->assertStringNotContainsString('private-value', json_encode($record->toArray(), JSON_THROW_ON_ERROR));
        }
        $this->assertSame(RuntimeException::class, $records[1]->context['exception_type']);
    }
}
