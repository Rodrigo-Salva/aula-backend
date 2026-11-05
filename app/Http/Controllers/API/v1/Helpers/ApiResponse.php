<?php

namespace App\Http\Controllers\API\v1\Helpers;

use Illuminate\Http\JsonResponse;

/**
 * Constructor de respuestas JSON para mensajes y datos simples.
 *
 *   ApiResponse::createResponse()->withStatusCode(201)->withMessage('Listo.')->withData(['id' => 1])->build();
 *
 * Los recursos y listas se devuelven con los Resources de `Http/Resources/v1`; esta clase es para
 * respuestas que solo llevan un mensaje y, opcionalmente, algunos datos.
 */
class ApiResponse
{
    private int $statusCode = 200;

    private ?string $message = null;

    private mixed $data = null;

    public static function createResponse(): self
    {
        return new self;
    }

    public function withStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;

        return $this;
    }

    public function withMessage(string $message): self
    {
        $this->message = $message;

        return $this;
    }

    public function withData(mixed $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function build(): JsonResponse
    {
        $body = [];
        if ($this->message !== null) {
            $body['message'] = $this->message;
        }
        if ($this->data !== null) {
            $body['data'] = $this->data;
        }

        return response()->json($body, $this->statusCode);
    }
}
