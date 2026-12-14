<?php

namespace Tests\Feature;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QueueStage;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PickupPaymentReleaseTest extends TestCase
{
    use RefreshDatabase;

    private function createReadyForPickupOrder(User $actor): Order
    {
        $category = Category::factory()->create(['price_per_kg' => 60.00]);
        $orderService = app(OrderService::class);
        $queueService = app(QueueService::class);

        $order = $orderService->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Liza Soberano',
            'customer_contact' => '09179998888',
            'customer_address' => '500 Palm Ave',
            'weight_kg' => 5.0,
            'priority' => OrderPriority::Normal->value,
        ], $actor);

        foreach ([QueueStage::Washing, QueueStage::Drying, QueueStage::Folding] as $stage) {
            $queue = $order->queues()->where('stage', $stage->value)->firstOrFail();
            $queueService->startStage($queue, $actor);
            $queueService->finishStage($queue, $actor);
        }

        return $order->fresh();
    }

    public function test_payment_is_rejected_before_ready_for_pickup(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $order = app(OrderService::class)->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Early Payer',
            'customer_contact' => '09171110000',
            'customer_address' => 'Street 1',
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ], $staff);

        $response = $this->actingAs($staff)->post(route('orders.pay', $order), [
            'payment_method' => PaymentMethod::Cash->value,
            'amount_paid' => 100.00,
        ]);

        $response->assertSessionHasErrors('payment');
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_release_is_blocked_without_full_payment_and_partial_payment_is_rejected(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createReadyForPickupOrder($staff);

        // Attempt release while unpaid
        $this->actingAs($staff)
            ->post(route('orders.release', $order))
            ->assertSessionHasErrors('release');
        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);

        // Attempt partial payment (total is 300.00)
        $this->actingAs($staff)->post(route('orders.pay', $order), [
            'payment_method' => PaymentMethod::Gcash->value,
            'amount_paid' => 150.00,
        ])->assertSessionHasErrors('payment');
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_full_payment_then_release_succeeds_and_prevents_duplicate_payment_or_release(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createReadyForPickupOrder($staff);

        // Record full payment without immediate release
        $this->actingAs($staff)->post(route('orders.pay', $order), [
            'payment_method' => PaymentMethod::Gcash->value,
            'amount_paid' => 300.00,
            'release_immediately' => 0,
        ])->assertRedirect(route('orders.payment-release', $order));

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentMethod::Gcash, $order->payment_method);
        $this->assertNotNull($order->payment_date);
        $this->assertSame(OrderStatus::ReadyForPickup, $order->status);

        // Duplicate payment blocked
        $this->actingAs($staff)->post(route('orders.pay', $order), [
            'payment_method' => PaymentMethod::Cash->value,
            'amount_paid' => 300.00,
        ])->assertSessionHasErrors('payment');

        // Release laundry
        $this->actingAs($staff)
            ->post(route('orders.release', $order))
            ->assertRedirect(route('orders.payment-release', $order));
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);

        // Duplicate release blocked
        $this->actingAs($staff)
            ->post(route('orders.release', $order))
            ->assertSessionHasErrors('release');
    }
}
