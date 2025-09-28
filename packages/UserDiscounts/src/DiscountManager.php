<?php

namespace Acme\UserDiscounts;

use Acme\UserDiscounts\Events\DiscountApplied;
use Acme\UserDiscounts\Events\DiscountAssigned;
use Acme\UserDiscounts\Events\DiscountRevoked;
use Acme\UserDiscounts\Models\Discount;
use Acme\UserDiscounts\Models\DiscountAudit;
use Acme\UserDiscounts\Models\UserDiscount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

class DiscountManager
{
    public function assign(int $userId, int $discountId, int $maxUses = 1): UserDiscount
    {
        $existing = UserDiscount::where('user_id', $userId)->where('discount_id', $discountId)->first();
        if ($existing) {
            return $existing; // Idempotent
        }

        $userDiscount = UserDiscount::create([
            'user_id' => $userId,
            'discount_id' => $discountId,
            'max_uses' => $maxUses,
        ]);

        Event::dispatch(new DiscountAssigned($userDiscount));

        return $userDiscount;
    }

    public function revoke(int $userId, int $discountId): void
    {
        $userDiscount = UserDiscount::where('user_id', $userId)->where('discount_id', $discountId)->first();
        if ($userDiscount && is_null($userDiscount->revoked_at)) {
            $userDiscount->update(['revoked_at' => now()]);
            Event::dispatch(new DiscountRevoked($userDiscount));
        }
    }

    public function eligibleFor(int $userId, ?int $discountId = null): bool|array
    {
        $query = UserDiscount::where('user_id', $userId);
        if ($discountId) {
            $query->where('discount_id', $discountId);
            return (bool) $query->first()?->isEligible();
        }

        return $query->get()->filter(fn($ud) => $ud->isEligible())->toArray();
    }

    public function apply(int $userId, float $amount): float
    {
        return DB::transaction(function () use ($userId, $amount) {
            $eligibleDiscounts = $this->eligibleFor($userId);
            if (empty($eligibleDiscounts)) {
                return $amount;
            }

            // Sort discounts based on config stacking order
            $sortBy = config('user-discounts.stacking_order', 'percentage_desc');
            usort($eligibleDiscounts, function ($a, $b) use ($sortBy) {
                $aPercent = $a['discount']['percentage'];
                $bPercent = $b['discount']['percentage'];
                $aCreated = $a['created_at'];
                $bCreated = $b['created_at'];

                return match ($sortBy) {
                    'percentage_asc' => $aPercent <=> $bPercent,
                    'percentage_desc' => $bPercent <=> $aPercent,
                    'created_asc' => $aCreated <=> $bCreated,
                    'created_desc' => $bCreated <=> $aCreated,
                    default => 0,
                };
            });

            $totalDiscountPercent = 0;
            $discountedAmount = $amount;

            foreach ($eligibleDiscounts as $userDiscountArray) {
                $userDiscount = UserDiscount::lockForUpdate()->find($userDiscountArray['id']);
                if (!$userDiscount->isEligible()) {
                    continue; // Race condition check
                }

                $discountPercent = $userDiscount->discount->percentage;
                $totalDiscountPercent += $discountPercent;

                // Cap total percentage
                if ($totalDiscountPercent > config('user-discounts.max_percentage_cap', 100)) {
                    $totalDiscountPercent = config('user-discounts.max_percentage_cap', 100);
                }

                $discountedAmount = $amount * (1 - $totalDiscountPercent / 100);

                // Increment usage atomically
                $userDiscount->increment('usage_count');

                // Audit
                $audit = DiscountAudit::create([
                    'user_discount_id' => $userDiscount->id,
                    'original_amount' => $amount,
                    'discounted_amount' => $discountedAmount,
                ]);

                Event::dispatch(new DiscountApplied($audit));
            }

            // Round final amount
            return round($discountedAmount, config('user-discounts.rounding', 2));
        });
    }
}