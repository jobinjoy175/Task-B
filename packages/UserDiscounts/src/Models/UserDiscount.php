<?php

namespace Acme\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDiscount extends Model
{
    protected $fillable = ['user_id', 'discount_id', 'max_uses', 'usage_count', 'revoked_at'];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class); // Assume User model exists
    }

    public function isEligible(): bool
    {
        return is_null($this->revoked_at) &&
               $this->discount->isActive() &&
               $this->usage_count < $this->max_uses;
    }
}