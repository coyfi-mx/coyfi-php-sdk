<?php

namespace Tests\Unit;

use Coyfi\Cfdi;
use Coyfi\Nodes\PaymentRelatedDocumentTax;
use Coyfi\Nodes\Tax;
use Tests\TestCase;

class TaxRetentionTest extends TestCase
{
    /**
     * @test
     */
    public function taxesAreTransfersByDefault(): void
    {
        $tax = new Tax(['rate' => 0.16, 'type' => '002', 'factor' => 'Tasa']);
        $related_tax = new PaymentRelatedDocumentTax(['rate' => 0.16, 'type' => '002', 'factor' => 'Tasa']);

        $this->assertSame(['rate' => 0.16, 'type' => '002', 'factor' => 'Tasa', 'is_retention' => false], $tax->toArray());
        $this->assertSame(['rate' => 0.16, 'type' => '002', 'factor' => 'Tasa', 'is_retention' => false], $related_tax->toArray());
    }

    /**
     * @test
     */
    public function retentionsAreSent(): void
    {
        $tax = new Tax(['rate' => 0.1, 'type' => '001', 'factor' => 'Tasa', 'is_retention' => true]);

        $this->assertTrue($tax->toArray()['is_retention']);
    }

    /**
     * @test
     */
    public function retentionIsMappedFromArray(): void
    {
        $cfdi = Cfdi::fromArray([
            'items' => [[
                'code' => '84111506',
                'description' => 'Honorarios',
                'unit_price' => 100,
                'subtotal' => 100,
                'unit' => 'E48',
                'quantity' => 1,
                'tax_breakdown' => '02',
                'taxes' => [
                    ['rate' => 0.16, 'type' => '002', 'factor' => 'Tasa'],
                    ['rate' => 0.1, 'type' => '001', 'factor' => 'Tasa', 'is_retention' => true],
                ],
            ]],
        ]);

        $taxes = $cfdi->toArray()['items'][0]['taxes'];
        $this->assertFalse($taxes[0]['is_retention']);
        $this->assertTrue($taxes[1]['is_retention']);
    }
}
