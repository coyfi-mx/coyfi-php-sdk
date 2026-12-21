<?php

namespace Coyfi\Exceptions;

use Exception;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class APIException extends Exception
{
    private ResponseInterface $response;
    private ?RequestInterface $request;

    /**
     * Respuesta decodificada (null si el body no es JSON).
     *
     * @var array|null
     */
    private $data;

    public function __construct($response, $request = null)
    {
        $this->response = $response;
        $this->request = $request;

        $body = $this->response->getBody();
        $data = json_decode((string) $body, true);
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $this->data = is_array($data) ? $data : null;

        parent::__construct($this->resolveMessage());
    }

    public function getResponse()
    {
        return $this->response;
    }

    public function getRequest()
    {
        return $this->request;
    }

    public function getStatusCode(): int
    {
        return $this->response->getStatusCode();
    }

    /**
     * Errores de validación de la API (`errors` de una respuesta 422), por campo.
     *
     * @return array<string, array<string>>
     */
    public function getErrors(): array
    {
        $errors = $this->data['errors'] ?? [];

        return is_array($errors) ? $errors : [];
    }

    private function resolveMessage(): string
    {
        $message = $this->data['message'] ?? null;
        if (is_array($message)) {
            $message = reset($message);
        }
        if (is_string($message) && $message !== '') {
            return $message;
        }

        return trim('HTTP ' . $this->response->getStatusCode() . ' ' . $this->response->getReasonPhrase());
    }
}
