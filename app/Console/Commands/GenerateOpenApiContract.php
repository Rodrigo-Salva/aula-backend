<?php

namespace App\Console\Commands;

use App\Services\OpenApiContract;
use Illuminate\Console\Command;

class GenerateOpenApiContract extends Command
{
    protected $signature = 'openapi:generate {--check : Falla si el archivo generado no coincide}';

    protected $description = 'Genera el contrato OpenAPI desde las rutas reales';

    public function handle(OpenApiContract $generator): int
    {
        $path = base_path('docs/openapi.json');
        $json = json_encode($generator->enrichComponents($generator->build()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
        if ($this->option('check')) {
            if (! is_file($path) || file_get_contents($path) !== $json) {
                $this->error('docs/openapi.json está desactualizado. Ejecuta php artisan openapi:generate.');

                return self::FAILURE;
            }
            $this->info('Contrato OpenAPI actualizado.');

            return self::SUCCESS;
        }
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, $json);
        $this->info('Contrato generado: '.$path);

        return self::SUCCESS;
    }
}
