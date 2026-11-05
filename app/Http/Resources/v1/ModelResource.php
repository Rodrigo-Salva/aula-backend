<?php

namespace App\Http\Resources\v1;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Base de los recursos de la API.
 *
 * Expone los atributos del modelo (menos `$except`), los campos calculados de `extra()` y las
 * relaciones declaradas en `$relations` que ya estén cargadas. Las fechas (cast `date`) salen como Y-m-d.
 */
abstract class ModelResource extends JsonResource
{
    /** Atributos que nunca se exponen. */
    protected array $except = [];

    /** @var array<string, class-string<JsonResource>> relación => recurso */
    protected array $relations = [];

    /** Campos calculados adicionales. */
    protected function extra(): array
    {
        return [];
    }

    public function toArray(Request $request): array
    {
        $data = Arr::except($this->resource->attributesToArray(), $this->except);
        foreach ($this->resource->getCasts() as $key => $cast) {
            if ($cast === 'date' && isset($data[$key]) && ($value = $this->resource->getAttribute($key)) instanceof CarbonInterface) {
                $data[$key] = $value->format('Y-m-d');
            }
        }
        foreach ($this->extra() as $key => $value) {
            $data[$key] = $value;
        }
        foreach ($this->relations as $name => $resource) {
            if (! $this->resource->relationLoaded($name)) {
                continue;
            }
            $related = $this->resource->getRelation($name);
            $data[$name] = match (true) {
                $related === null => null,
                $related instanceof Collection => $resource::collection($related),
                default => new $resource($related),
            };
        }

        return $data;
    }
}
