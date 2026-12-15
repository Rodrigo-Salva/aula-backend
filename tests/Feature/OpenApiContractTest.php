<?php

namespace Tests\Feature;

use App\Services\OpenApiContract;
use Tests\TestCase;

class OpenApiContractTest extends TestCase
{
    public function test_checked_in_contract_covers_every_api_route_and_method(): void
    {
        $contract = json_decode(file_get_contents(base_path('docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR);
        $generator = app(OpenApiContract::class);
        $operationIds = [];
        foreach ($generator->apiRoutes() as $route) {
            $path = '/'.$route->uri();
            foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
                $operation = $contract['paths'][$path][strtolower($method)] ?? null;
                $this->assertNotNull($operation, "Falta {$method} {$path} en OpenAPI.");
                $this->assertNotContains($operation['operationId'], $operationIds, 'Los operationId deben ser únicos.');
                $operationIds[] = $operation['operationId'];
            }
        }
        $this->assertSame('3.1.0', $contract['openapi']);
        $this->assertArrayHasKey('bearerAuth', $contract['components']['securitySchemes']);
    }

    public function test_contract_file_is_reproducible(): void
    {
        $this->artisan('openapi:generate --check')->assertSuccessful();
    }
}
