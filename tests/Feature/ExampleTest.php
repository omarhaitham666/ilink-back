<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_health(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/api/v1/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_isolation(): void
    {
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('UTC', config('app.timezone'));
        $this->get('/api/v1/missing')->assertNotFound()->assertJsonStructure(['message']);
        $this->postJson('/oauth/token')->assertNotFound();
    }
}
