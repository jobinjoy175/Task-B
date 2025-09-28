<?php

namespace Acme\UserDiscounts\Events;

use Acme\UserDiscounts\Models\UserDiscount;
use Illuminate\Foundation\Events\Dispatchable;

class DiscountRevoked
{
    use Dispatchable;

    public UserDiscount $userDiscount;

    public function __construct(UserDiscount $userDiscount)
    {
        $this->userDiscount = $userDiscount;
    }
}