<?php

namespace Coyfi;

use Coyfi\Exceptions\APIException;
use Coyfi\Exceptions\NoKeyProvidedException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Psr\Http\Message\ResponseInterface;

class ApiResource
{
    /**
     * Handler de Guzzle para pruebas (p. ej. un HandlerStack con MockHandler).
     *
     * @internal
     *
     * @var callable|null
     */
    private static $handler = null;

    public $client;

    public function __construct()
    {
        if (! Coyfi::getKey() || ! Coyfi::getSecret()) {
            throw new NoKeyProvidedException;
        }

        $options = [
            'base_uri' => Coyfi::getApiUrl(),
            'auth' => [Coyfi::getKey(), Coyfi::getSecret()],
            'timeout' => 60.0,
        ];

        if (self::$handler) {
            $options['handler'] = self::$handler;
        }

        $this->client = new Client($options);
    }

    /**
     * @internal Solo para pruebas.
     */
    public static function setHandler(?callable $handler): void
    {
        self::$handler = $handler;
    }

    /**
     * @throws APIException
     */
    public static function post($uri, $json = [])
    {
        $apiResource = ApiResource::getInstance();
        try {
            $response = $apiResource->client->request(
                'POST',
                $uri,
                [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'X-Requested-With' => 'XMLHttpRequest',
                    ],
                    'json' => $json,
                ]
            );

            return $apiResource->processResponse($response);
        } catch (ClientException $exception) {
            throw new APIException($exception->getResponse(), $exception->getRequest());
        }
    }

    /**
     * @throws APIException
     */
    public static function put($uri, $json = [])
    {
        $apiResource = ApiResource::getInstance();
        try {
            $response = $apiResource->client->request(
                'PUT',
                $uri,
                [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'X-Requested-With' => 'XMLHttpRequest',
                    ],
                    'json' => array_merge($json, ['_method' => 'PUT']),
                ]
            );

            return $apiResource->processResponse($response);
        } catch (ClientException $exception) {
            throw new APIException($exception->getResponse(), $exception->getRequest());
        }
    }

    /**
     * @throws APIException
     */
    public static function get($uri, $json = [])
    {
        $apiResource = ApiResource::getInstance();
        try {
            $response = $apiResource->client->request(
                'GET',
                $uri,
                [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'X-Requested-With' => 'XMLHttpRequest',
                    ],
                    'query' => $json,
                ]
            );

            return $apiResource->processResponse($response);
        } catch (ClientException $exception) {
            throw new APIException($exception->getResponse(), $exception->getRequest());
        }
    }

    /**
     * Crea el cliente en cada petición con las credenciales vigentes de Coyfi::setup(),
     * para que un mismo proceso pueda alternar entre varias cuentas (una por emisor).
     */
    private static function getInstance(): ApiResource
    {
        return new static;
    }

    /**
     * JSON se decodifica a arreglo; cualquier otro tipo (PDF, XML, etc.) se regresa como string.
     */
    private function processResponse(ResponseInterface $response)
    {
        $body = (string) $response->getBody();
        $contentType = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'))[0]));

        if ($contentType === 'application/json' || substr($contentType, -5) === '+json') {
            return json_decode($body, true);
        }

        return $body;
    }
}
