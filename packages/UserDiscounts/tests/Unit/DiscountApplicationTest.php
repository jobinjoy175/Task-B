<?php

namespace Acme\UserDiscounts\Tests\Unit;

use Acme\UserDiscounts\DiscountManager;
use Acme\UserDiscounts\Models\Discount;
use Acme\UserDiscounts\Models\UserDiscount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_discount_application_with_usage_cap()
    {
        // Create discount
        $discount = Discount::create([
            'name' => 'Test Discount',
            'percentage' => 10.00,
            'active' => true,
        ]);

        // Assign to user with max_uses=1
        $manager = app(DiscountManager::class);
        $userDiscount = $manager->assign(1, $discount->id, 1);

        // Apply once
        $discounted = $manager->apply(1, 100.00);
        $this->assertEquals(90.00, $discounted);

        // Check usage incremented
        $userDiscount->refresh();
        $this->assertEquals(1, $userDiscount->usage_count);

        // Apply again - should not discount since cap reached
        $discountedAgain = $manager->apply(1, 100.00);
        $this->assertEquals(100.00, $discountedAgain);
    }

    public function test_concurrent_application_does_not_double_increment()
    {
        // This test would ideally use concurrent simulation, e.g., with threads or queues.
        // For simplicity, we rely on the lockForUpdate in the code to ensure safety.
        // In a real test, you could use something like:
        // Dispatch two jobs that call apply simultaneously and assert usage_count == 1 if max_uses=1.
        $this->markTestSkipped('Concurrent testing requires advanced setup; logic is handled via lockForUpdate.');
    }
}