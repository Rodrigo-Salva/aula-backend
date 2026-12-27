<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Traslado único de los datos de la instalación anterior en MySQL a PostgreSQL. */
class CopyFromMysql extends Command
{
    protected $signature = 'school:copy-from-mysql {--force : Reemplazar los usuarios que ya existan en PostgreSQL}';

    protected $description = 'Copia los datos de la base MySQL (variables LEGACY_DB_*) a la base PostgreSQL ya migrada';

    /** Tablas temporales o propias de cada instalación. */
    private const SKIP = ['migrations', 'cache', 'cache_locks', 'sessions'];

    public function handle(): int
    {
        try {
            if (DB::getDriverName() !== 'pgsql') {
                throw new RuntimeException('La base activa debe ser PostgreSQL (DB_CONNECTION=pgsql).');
            }
            if (DB::table('users')->exists() && ! $this->option('force')) {
                throw new RuntimeException('La base PostgreSQL ya tiene usuarios. Usa --force solo si quieres reemplazarlos.');
            }
            $source = DB::connection('legacy_mysql');
            $tables = $this->tablesInDependencyOrder();
            foreach ($tables as $table) {
                if (! $source->getSchemaBuilder()->hasTable($table)) {
                    throw new RuntimeException("Falta la tabla {$table} en MySQL. Actualiza primero esa base con sus migraciones.");
                }
            }

            DB::transaction(function () use ($source, $tables): void {
                DB::statement('TRUNCATE TABLE '.implode(', ', $tables).' RESTART IDENTITY CASCADE');
                foreach ($tables as $table) {
                    $columns = Schema::getColumnListing($table);
                    $rows = 0;
                    $source->table($table)->orderBy($source->getSchemaBuilder()->getColumnListing($table)[0])
                        ->chunk(500, function ($chunk) use ($table, $columns, &$rows): void {
                            DB::table($table)->insert($chunk->map(fn ($row) => array_intersect_key((array) $row, array_flip($columns)))->all());
                            $rows += $chunk->count();
                        });
                    if (DB::table($table)->count() !== $source->table($table)->count()) {
                        throw new RuntimeException("La cantidad de registros no coincide en {$table}.");
                    }
                    $this->line(str_pad($table, 32).$rows);
                }
                $this->resetSequences($tables);
            });
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            $this->warn('No se guardó ningún cambio en PostgreSQL.');

            return self::FAILURE;
        }
        $this->info('Datos copiados. MySQL no se modificó.');

        return self::SUCCESS;
    }

    /** @return list<string> Primero las tablas referenciadas, para respetar las claves foráneas. */
    private function tablesInDependencyOrder(): array
    {
        $pending = array_values(array_diff(Schema::getTableListing('public', false), self::SKIP));
        $ordered = [];
        while ($pending !== []) {
            $ready = array_values(array_filter($pending, fn (string $table) => collect(Schema::getForeignKeys($table))
                ->every(fn (array $key) => $key['foreign_table'] === $table || in_array($key['foreign_table'], $ordered, true))));
            if ($ready === []) {
                throw new RuntimeException('Hay claves foráneas circulares: '.implode(', ', $pending));
            }
            $ordered = array_merge($ordered, $ready);
            $pending = array_values(array_diff($pending, $ready));
        }

        return $ordered;
    }

    private function resetSequences(array $tables): void
    {
        foreach ($tables as $table) {
            $hasSequence = collect(Schema::getColumns($table))->contains(fn (array $column) => $column['name'] === 'id' && $column['auto_increment']);
            if ($hasSequence) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM {$table}");
            }
        }
    }
}
