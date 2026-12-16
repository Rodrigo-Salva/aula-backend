<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::select('SELECT 1')),
            'cache' => $this->check(function (): void {
                $key = 'health:'.bin2hex(random_bytes(8));
                Cache::put($key, 'ok', 10);
                if (Cache::get($key) !== 'ok') {
                    throw new \RuntimeException('Cache unavailable.');
                }
                Cache::forget($key);
            }),
            'storage' => $this->check(function (): void {
                $path = storage_path('app/private/.health-'.bin2hex(random_bytes(8)));
                if (File::put($path, 'ok', true) === false) {
                    throw new \RuntimeException('Storage unavailable.');
                }
                File::delete($path);
            }),
            'queue' => $this->check(function (): void {
                if (config('queue.default') === 'database' && ! Schema::hasTable(config('queue.connections.database.table', 'jobs'))) {
                    throw new \RuntimeException('Queue table unavailable.');
                }
            }),
        ];
        $ready = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $ready ? 'ok' : 'degraded',
            'checks' => $checks,
            'checked_at' => now()->toIso8601String(),
        ], $ready ? 200 : 503);
    }

    private function check(callable $operation): bool
    {
        try {
            $operation();

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
