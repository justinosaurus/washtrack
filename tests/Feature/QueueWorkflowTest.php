<?php

namespace Tests\Feature;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Queue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_progresses_sequentially_from_washing_to_drying_to_folding_to_ready_for_pickup(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Pedro Santos',
            'customer_contact' => '09178889999',
            'customer_address' => '789 Luna St',
            'category_id' => $category->id,
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $order = Order::query()->firstOrFail();
        $washingQueue = $order->queues()->where('stage', QueueStage::Washing->value)->firstOrFail();

        // Cannot finish stage before starting
        $this->actingAs($staff)
            ->post(route('queue.finish', $washingQueue))
            ->assertSessionHasErrors('queue');

        // Start Washing
        $this->actingAs($staff)->post(route('queue.start', $washingQueue))->assertRedirect(route('queue.index'));
        $this->assertSame(QueueStatus::Processing, $washingQueue->fresh()->status);
        $this->assertSame(OrderStatus::Washing, $order->fresh()->status);

        // Finish Washing -> creates Drying (waiting), keeps Washing (completed)
        $this->actingAs($staff)->post(route('queue.finish', $washingQueue))->assertRedirect(route('queue.index'));
        $this->assertSame(QueueStatus::Completed, $washingQueue->fresh()->status);
        $this->assertSame(OrderStatus::Drying, $order->fresh()->status);

        $dryingQueue = $order->queues()->where('stage', QueueStage::Drying->value)->firstOrFail();
        $this->assertSame(QueueStatus::Waiting, $dryingQueue->status);
        $this->assertSame(OrderPriority::Normal, $dryingQueue->priority);

        // Start & Finish Drying -> creates Folding (waiting)
        $this->actingAs($staff)->post(route('queue.start', $dryingQueue))->assertRedirect(route('queue.index'));
        $this->assertSame(QueueStatus::Processing, $dryingQueue->fresh()->status);

        $this->actingAs($staff)->post(route('queue.finish', $dryingQueue))->assertRedirect(route('queue.index'));
        $this->assertSame(QueueStatus::Completed, $dryingQueue->fresh()->status);
        $this->assertSame(OrderStatus::Folding, $order->fresh()->status);

        $foldingQueue = $order->queues()->where('stage', QueueStage::Folding->value)->firstOrFail();
        $this->assertSame(QueueStatus::Waiting, $foldingQueue->status);

        // Start & Finish Folding -> Ready for Pickup
        $this->actingAs($staff)->post(route('queue.start', $foldingQueue))->assertRedirect(route('queue.index'));
        $this->actingAs($staff)->post(route('queue.finish', $foldingQueue))->assertRedirect(route('queue.index'));

        $this->assertSame(QueueStatus::Completed, $foldingQueue->fresh()->status);
        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);

        // All 3 historical queue records remain intact
        $this->assertSame(3, $order->queues()->count());
    }

    public function test_unified_queue_page_displays_all_three_stages_and_normal_express_queues_in_fifo_order(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'First Normal Customer',
            'customer_contact' => '09170000001',
            'customer_address' => 'Addr 1',
            'category_id' => $category->id,
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Second Normal Customer',
            'customer_contact' => '09170000002',
            'customer_address' => 'Addr 2',
            'category_id' => $category->id,
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Express VIP Customer',
            'customer_contact' => '09170000003',
            'customer_address' => 'Addr 3',
            'category_id' => $category->id,
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Express->value,
        ]);

        $response = $this->actingAs($staff)->get(route('queue.index'));
        $response->assertOk();
        $response->assertSee('Washing');
        $response->assertSee('Drying');
        $response->assertSee('Folding');
        $response->assertSee('Normal Queue');
        $response->assertSee('Express Queue');
        $response->assertSeeInOrder(['First Normal Customer', 'Second Normal Customer']);
        $response->assertSee('Express VIP Customer');

        // Staff can manually start Normal order even while Express is waiting
        $normalQueue = Queue::query()
            ->where('priority', OrderPriority::Normal->value)
            ->orderBy('id')
            ->firstOrFail();

        $this->actingAs($staff)->post(route('queue.start', $normalQueue))->assertRedirect(route('queue.index'));
        $this->assertSame(QueueStatus::Processing, $normalQueue->fresh()->status);
    }

    public function test_queue_ajax_start_and_finish_return_updated_board_json(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'AJAX Customer',
            'customer_contact' => '09170009999',
            'customer_address' => 'Addr AJAX',
            'category_id' => $category->id,
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $queue = Queue::query()->firstOrFail();

        $startJson = $this->actingAs($staff)->postJson(route('queue.start', $queue));
        $startJson->assertOk()
            ->assertJsonStructure(['message', 'html']);
        $this->assertSame(QueueStatus::Processing, $queue->fresh()->status);

        $finishJson = $this->actingAs($staff)->postJson(route('queue.finish', $queue));
        $finishJson->assertOk()
            ->assertJsonStructure(['message', 'html']);
        $this->assertSame(QueueStatus::Completed, $queue->fresh()->status);
        $this->assertDatabaseHas('queues', [
            'order_id' => $queue->order_id,
            'stage' => QueueStage::Drying->value,
            'status' => QueueStatus::Waiting->value,
        ]);
    }
}
