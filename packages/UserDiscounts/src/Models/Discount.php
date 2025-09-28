<?php

namespace Acme\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['name', 'percentage', 'active', 'expires_at'];

    public function isActive(): bool
    {
        return $this->active && ($this->expires_at === null || $this->expires_at > now());
    }
}