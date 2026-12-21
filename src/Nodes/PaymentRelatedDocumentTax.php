<?php

namespace Coyfi\Nodes;

use Coyfi\CoyfiObject;

class PaymentRelatedDocumentTax extends CoyfiObject
{
    public $rate;
    public $type;
    public $factor;

    /**
     * true = retención, false = traslado.
     */
    public $is_retention = false;
}
