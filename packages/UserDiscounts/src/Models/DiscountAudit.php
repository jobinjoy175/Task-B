<?php

namespace Acme\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountAudit extends Model
{
    protected $fillable = ['user_discount_id', 'original_amount', 'discounted_amount'];
}