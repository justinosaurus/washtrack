<?php

namespace Tests\Feature;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_cancel_waiting_order_in_washing(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $order = app(OrderService::class)->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Ana Reyes',
            'customer_contact' => '09171112222',
            'customer_address' => '100 Main St',
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Normal->value,
        ], $staff);

        $response = $this->actingAs($staff)->post(route('orders.cancel', $order), [
            'cancellation_reason' => 'Customer withdrew laundry before washing.',
        ]);

        $response->assertRedirect(route('orders.show', $order));
        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame($staff->id, $order->cancelled_by);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame('Customer withdrew laundry before washing.', $order->cancellation_reason);

        $this->assertDatabaseHas('queues', [
            'order_id' => $order->id,
            'stage' => QueueStage::Washing->value,
            'status' => QueueStatus::Cancelled->value,
        ]);
    }

    public function test_staff_cannot_cancel_processing_order_while_administrator_can(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $orderService = app(OrderService::class);
        $queueService = app(QueueService::class);

        $order = $orderService->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Carlos Garcia',
            'customer_contact' => '09173334444',
            'customer_address' => '200 Pine St',
            'weight_kg' => 4.0,
            'priority' => OrderPriority::Normal->value,
        ], $staff);

        $washingQueue = $order->queues()->firstOrFail();
        $queueService->startStage($washingQueue, $staff);
        $queueService->finishStage($washingQueue, $staff);

        $dryingQueue = $order->queues()->where('stage', QueueStage::Drying->value)->firstOrFail();
        $queueService->startStage($dryingQueue, $staff);

        // Staff forbidden from cancelling processing order
        $this->actingAs($staff)->post(route('orders.cancel', $order), [
            'cancellation_reason' => 'Staff trying to cancel active order',
        ])->assertForbidden();

        // Administrator can cancel and completed Washing record is preserved
        $this->actingAs($admin)->post(route('orders.cancel', $order), [
            'cancellation_reason' => 'Customer requested cancellation during drying.',
        ])->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(QueueStatus::Completed, $washingQueue->fresh()->status);
        $this->assertSame(QueueStatus::Cancelled, $dryingQueue->fresh()->status);
    }

    public function test_ready_for_pickup_orders_cannot_be_cancelled_even_by_administrator(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $orderService = app(OrderService::class);
        $queueService = app(QueueService::class);

        $order = $orderService->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Elena Cruz',
            'customer_contact' => '09175556666',
            'customer_address' => '300 Oak St',
            'weight_kg' => 2.5,
            'priority' => OrderPriority::Normal->value,
        ], $admin);

        foreach ([QueueStage::Washing, QueueStage::Drying, QueueStage::Folding] as $stage) {
            $queue = $order->queues()->where('stage', $stage->value)->firstOrFail();
            $queueService->startStage($queue, $admin);
            $queueService->finishStage($queue, $admin);
        }

        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);

        $response = $this->actingAs($admin)->post(route('orders.cancel', $order), [
            'cancellation_reason' => 'Late cancellation attempt',
        ]);

        $response->assertSessionHasErrors('cancellation_reason');
        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);
    }
}
