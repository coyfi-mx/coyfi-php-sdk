<?php

namespace Tests\Unit;

use Coyfi\ApiResource;
use Coyfi\Cfdi;
use Coyfi\Coyfi;
use Coyfi\Exceptions\APIException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class ApiResourceTest extends TestCase
{
    /**
     * @var array
     */
    private $history = [];

    /**
     * @var MockHandler
     */
    private $mock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->history = [];
        $this->mock = new MockHandler;
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));
        ApiResource::setHandler($stack);
    }

    protected function tearDown(): void
    {
        ApiResource::setHandler(null);
        parent::tearDown();
    }

    private function json(array $data, int $status = 200, string $contentType = 'application/json'): Response
    {
        return new Response($status, ['Content-Type' => $contentType], json_encode($data));
    }

    private function authorizationHeader(int $index): string
    {
        return $this->history[$index]['request']->getHeaderLine('Authorization');
    }

    /**
     * @test
     */
    public function credentialsCanBeSwitchedInTheSameProcess(): void
    {
        $this->mock->append($this->json(['ok' => 1]), $this->json(['ok' => 2]), $this->json(['ok' => 3]));

        Coyfi::setup('key-a', 'secret-a');
        ApiResource::get('account');
        Coyfi::setup('key-b', 'secret-b');
        ApiResource::get('account');
        Coyfi::setup('key-a', 'secret-a');
        ApiResource::get('account');

        $this->assertSame('Basic ' . base64_encode('key-a:secret-a'), $this->authorizationHeader(0));
        $this->assertSame('Basic ' . base64_encode('key-b:secret-b'), $this->authorizationHeader(1));
        $this->assertSame('Basic ' . base64_encode('key-a:secret-a'), $this->authorizationHeader(2));
    }

    /**
     * @test
     */
    public function apiUrlCanBeSetWithSetup(): void
    {
        $this->mock->append($this->json([]), $this->json([]));

        Coyfi::setup('key', 'secret', 'https://sandbox.example.test/api');
        ApiResource::get('cfdi/ABC');
        Coyfi::setup('key', 'secret');
        ApiResource::get('cfdi/ABC');

        $this->assertSame('https://sandbox.example.test/api/cfdi/ABC', (string) $this->history[0]['request']->getUri());
        $this->assertSame(Coyfi::config('sdk.api_url') . 'cfdi/ABC', (string) $this->history[1]['request']->getUri());
    }

    /**
     * @test
     */
    public function putKeepsThePayloadAndAddsTheMethodField(): void
    {
        $this->mock->append($this->json([]));
        Coyfi::setup('key', 'secret');

        ApiResource::put('cfdi/ABC', ['invoice_number' => 10, 'items' => [['code' => '01010101']]]);

        $this->assertSame(
            ['invoice_number' => 10, 'items' => [['code' => '01010101']], '_method' => 'PUT'],
            json_decode((string) $this->history[0]['request']->getBody(), true)
        );
    }

    /**
     * @test
     */
    public function responsesAreParsedByMimeType(): void
    {
        $this->mock->append(
            $this->json(['a' => 1], 200, 'application/json; charset=utf-8'),
            new Response(200, ['Content-Type' => 'text/xml; charset=UTF-8'], '<xml/>'),
            new Response(200, ['Content-Type' => 'application/xml'], '<xml2/>'),
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4'),
            new Response(200, [], 'sin content-type')
        );
        Coyfi::setup('key', 'secret');

        $this->assertSame(['a' => 1], ApiResource::get('a'));
        $this->assertSame('<xml/>', ApiResource::get('b'));
        $this->assertSame('<xml2/>', ApiResource::get('c'));
        $this->assertSame('%PDF-1.4', ApiResource::get('d'));
        $this->assertSame('sin content-type', ApiResource::get('e'));
    }

    /**
     * @test
     */
    public function validationErrorsAreExposed(): void
    {
        $this->mock->append($this->json([
            'message' => 'The receiver.rfc field is required.',
            'errors' => ['receiver.rfc' => ['The receiver.rfc field is required.']],
        ], 422));
        Coyfi::setup('key', 'secret');

        try {
            ApiResource::post('cfdi', []);
            $this->fail('Se esperaba APIException');
        } catch (APIException $exception) {
            $this->assertSame('The receiver.rfc field is required.', $exception->getMessage());
            $this->assertSame(422, $exception->getStatusCode());
            $this->assertSame(['receiver.rfc' => ['The receiver.rfc field is required.']], $exception->getErrors());
            $this->assertStringContainsString('receiver.rfc', $exception->getResponse()->getBody()->getContents());
        }
    }

    /**
     * @test
     */
    public function arrayMessagesUseTheFirstOne(): void
    {
        $this->mock->append($this->json(['message' => ['Primero', 'Segundo']], 400));
        Coyfi::setup('key', 'secret');

        $this->expectException(APIException::class);
        $this->expectExceptionMessage('Primero');
        ApiResource::get('cfdi/ABC');
    }

    /**
     * @test
     */
    public function nonJsonErrorsDoNotBreakTheException(): void
    {
        $this->mock->append(new Response(404, ['Content-Type' => 'text/html'], '<h1>Not Found</h1>'));
        Coyfi::setup('key', 'secret');

        try {
            ApiResource::get('cfdi/NOPE');
            $this->fail('Se esperaba APIException');
        } catch (APIException $exception) {
            $this->assertSame('HTTP 404 Not Found', $exception->getMessage());
            $this->assertSame([], $exception->getErrors());
        }
    }

    /**
     * @test
     */
    public function serverErrorsKeepThrowingGuzzleExceptions(): void
    {
        // Compatibilidad: antes del cambio los 5xx salían como ServerException de Guzzle.
        $this->mock->append(new Response(500, ['Content-Type' => 'application/json'], '{"message":"Server Error"}'));
        Coyfi::setup('key', 'secret');

        $this->expectException(ServerException::class);
        ApiResource::get('cfdi/ABC');
    }

    /**
     * @test
     */
    public function cfdiOperationsUseTheCurrentCredentials(): void
    {
        $this->mock->append(new Response(200, ['Content-Type' => 'text/xml; charset=UTF-8'], '<cfdi/>'), new Response(200, ['Content-Type' => 'text/xml; charset=UTF-8'], '<cfdi2/>'));

        Coyfi::setup('emisor-1', 'secret-1');
        $this->assertSame('<cfdi/>', Cfdi::fromArray(['uuid' => 'UUID-1'])->downloadXML());
        Coyfi::setup('emisor-2', 'secret-2');
        $this->assertSame('<cfdi2/>', Cfdi::fromArray(['uuid' => 'UUID-2'])->downloadXML());

        $this->assertSame('Basic ' . base64_encode('emisor-1:secret-1'), $this->authorizationHeader(0));
        $this->assertSame('Basic ' . base64_encode('emisor-2:secret-2'), $this->authorizationHeader(1));
    }
}
