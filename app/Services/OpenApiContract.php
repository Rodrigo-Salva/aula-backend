<?php

namespace App\Services;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

class OpenApiContract
{
    public function __construct(private Router $router) {}

    public function build(): array
    {
        $paths = [];
        foreach ($this->apiRoutes() as $route) {
            $uri = '/'.$route->uri();
            foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
                $lower = strtolower($method);
                $paths[$uri][$lower] = $this->operation($route, $lower);
            }
        }
        ksort($paths);

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Aula API', 'version' => '1.0.0',
                'description' => 'Contrato de la API multiinstitución de Aula. Las rutas /api/v1 requieren resolver el colegio mediante subdominio o X-School; /api/platform/v1 pertenece al plano central.',
            ],
            'servers' => [['url' => '/', 'description' => 'Servidor actual']],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'Sanctum']],
                'schemas' => [
                    'Message' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string']]],
                    'Error' => ['type' => 'object', 'required' => ['message'], 'properties' => ['message' => ['type' => 'string']]],
                    'ValidationError' => ['type' => 'object', 'required' => ['message', 'errors'], 'properties' => ['message' => ['type' => 'string'], 'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]]]],
                    'DataEnvelope' => ['type' => 'object', 'properties' => ['data' => true, 'message' => ['type' => 'string']]],
                ],
            ],
        ];
    }

    public function apiRoutes(): array
    {
        return collect($this->router->getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v1/') || str_starts_with($route->uri(), 'api/platform/v1/'))
            ->sortBy(fn (Route $route) => $route->uri().'|'.implode(',', $route->methods()))->values()->all();
    }

    private function operation(Route $route, string $method): array
    {
        $uri = $route->uri();
        $action = $route->getActionName();
        $shortAction = str_contains($action, '\\') ? class_basename(strtok($action, '@')).'.'.(str_contains($action, '@') ? substr($action, strpos($action, '@') + 1) : '__invoke') : $action;
        $parameters = [];
        foreach ($route->parameterNames() as $parameter) {
            $parameters[] = ['name' => $parameter, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Identificador del recurso.'];
        }
        if (str_starts_with($uri, 'api/v1/')) {
            $parameters[] = ['$ref' => '#/components/parameters/SchoolHeader'];
        }
        $operation = [
            'operationId' => $this->operationId($method, $uri),
            'summary' => $shortAction,
            'tags' => [$this->tag($uri)],
            'parameters' => $parameters,
            'security' => $this->isPublic($uri) ? [] : [['bearerAuth' => []]],
            'responses' => [
                '200' => ['description' => 'Operación exitosa', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/DataEnvelope']]]],
                '401' => ['$ref' => '#/components/responses/Unauthenticated'],
                '403' => ['$ref' => '#/components/responses/Forbidden'],
                '422' => ['$ref' => '#/components/responses/ValidationFailed'],
            ],
        ];
        if ($method === 'post') {
            $operation['responses']['201'] = $operation['responses']['200'] + ['description' => 'Recurso creado'];
        }
        if (in_array($method, ['post', 'put', 'patch'], true)) {
            $operation['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object', 'additionalProperties' => true]]]];
        }
        if (str_ends_with($uri, '.pdf')) {
            $operation['responses']['200']['content'] = ['application/pdf' => ['schema' => ['type' => 'string', 'contentEncoding' => 'binary']]];
        }

        return $operation;
    }

    public function enrichComponents(array $contract): array
    {
        $contract['components']['parameters'] = [
            'SchoolHeader' => ['name' => 'X-School', 'in' => 'header', 'required' => false, 'description' => 'Slug del colegio. Requerido en desarrollo cuando no se usa subdominio.', 'schema' => ['type' => 'string']],
        ];
        $contract['components']['responses'] = [
            'Unauthenticated' => ['description' => 'Token ausente o inválido', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'Forbidden' => ['description' => 'Permiso insuficiente', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'ValidationFailed' => ['description' => 'Datos inválidos', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ValidationError']]]],
        ];

        return $contract;
    }

    private function operationId(string $method, string $uri): string
    {
        $name = preg_replace('/[^a-zA-Z0-9]+/', '_', str_replace(['{', '}'], '', $uri));

        return strtolower($method).'_'.trim((string) $name, '_');
    }

    private function tag(string $uri): string
    {
        $segments = explode('/', $uri);

        return str_starts_with($uri, 'api/platform') ? 'Platform '.$segments[3] : ucfirst($segments[2] ?? 'API');
    }

    private function isPublic(string $uri): bool
    {
        return in_array($uri, [
            'api/v1/school', 'api/v1/school/logo', 'api/v1/auth/login', 'api/v1/auth/forgot-password', 'api/v1/auth/reset-password',
            'api/platform/v1/auth/login',
        ], true);
    }
}
