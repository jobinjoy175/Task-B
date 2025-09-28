<?php

namespace Acme\UserDiscounts\Events;

use Acme\UserDiscounts\Models\DiscountAudit;
use Illuminate\Foundation\Events\Dispatchable;

class DiscountApplied
{
    use Dispatchable;

    public DiscountAudit $audit;

    public function __construct(DiscountAudit $audit)
    {
        $this->audit = $audit;
    }
}