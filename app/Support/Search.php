<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/** Búsqueda por texto parcial que ignora mayúsculas y tildes ("lucia" encuentra "Lucía"). */
class Search
{
    /** @param  list<string>  $columns  nombres fijos del código, nunca datos del usuario */
    public static function apply(Builder $query, array $columns, string $term): Builder
    {
        $pattern = '%'.$term.'%';
        $postgres = $query->getConnection()->getDriverName() === 'pgsql';

        return $query->where(function (Builder $where) use ($columns, $pattern, $postgres): void {
            foreach ($columns as $column) {
                $postgres
                    ? $where->orWhereRaw("unaccent({$where->qualifyColumn($column)}::text) ILIKE unaccent(?)", [$pattern])
                    : $where->orWhere($column, 'like', $pattern);
            }
        });
    }
}
