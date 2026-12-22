<?php

namespace Tests\Unit;

use Coyfi\ApiResource;
use Coyfi\Cfdi;
use Coyfi\Coyfi;
use Coyfi\Nodes\Receiver;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class InvoiceStatusTest extends TestCase
{
    protected function tearDown(): void
    {
        ApiResource::setHandler(null);
        parent::tearDown();
    }

    /**
     * @test
     */
    public function statusKeepsTheCancellationStatus(): void
    {
        Coyfi::setup('key', 'secret', 'https://sandbox.coyfi.test/api');
        ApiResource::setHandler(HandlerStack::create(new MockHandler([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'uuid' => 'abc',
                'status' => 'Vigente',
                'cancellation_status' => 'En proceso',
                'cancellable' => 'Cancelable con aceptación',
            ])),
        ])));

        $cfdi = new Cfdi(['uuid' => 'abc', 'total' => 116, 'receiver' => new Receiver(['rfc' => 'URE180429TM6'])]);
        $status = $cfdi->status();

        $this->assertSame('Vigente', $status->status);
        $this->assertSame('En proceso', $status->cancellation_status);
        $this->assertSame('abc', $status->uuid);
    }
}
