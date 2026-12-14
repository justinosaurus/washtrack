<?php

namespace Tests\Feature;

use App\Enums\ExpressPremiumType;
use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\PricingSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_calculates_total_server_side_generates_unique_stub_and_creates_washing_queue(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create([
            'name' => 'Regular Laundry',
            'price_per_kg' => 45.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_contact' => '09171234567',
            'customer_address' => '123 Mabini St',
            'category_id' => $category->id,
            'weight_kg' => 4.5,
            'priority' => OrderPriority::Express->value,
            'total_amount' => 1.00, // tampered frontend total should be ignored
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        $expectedStubPrefix = 'LND-'.now()->year.'-00001';
        $this->assertSame($expectedStubPrefix, $order->claim_stub_number);
        $this->assertSame('Regular Laundry', $order->category_name_snapshot);
        $this->assertEquals('45.00', $order->price_per_kg);
        $this->assertEquals('4.50', $order->weight_kg);
        $this->assertSame(ExpressPremiumType::Percentage, $order->express_premium_type);
        $this->assertEquals('25.00', $order->express_premium_rate);
        $this->assertEquals('50.63', $order->express_premium_amount);
        $this->assertEquals('253.13', $order->total_amount);
        $this->assertSame(OrderPriority::Express, $order->priority);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        $this->assertDatabaseHas('queues', [
            'order_id' => $order->id,
            'stage' => QueueStage::Washing->value,
            'priority' => OrderPriority::Express->value,
            'status' => QueueStatus::Waiting->value,
            'queue_number' => 1,
        ]);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $staff->id,
            'old_status' => null,
            'new_status' => OrderStatus::Pending->value,
        ]);
    }

    public function test_claim_stub_numbers_increment_uniquely(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        foreach (['Alice', 'Bob', 'Charlie'] as $customer) {
            $this->actingAs($staff)->post(route('orders.store'), [
                'customer_name' => $customer,
                'customer_contact' => '09170000000',
                'customer_address' => 'Test Address',
                'category_id' => $category->id,
                'weight_kg' => 2.0,
                'priority' => OrderPriority::Normal->value,
            ])->assertRedirect();
        }

        $stubs = Order::query()->orderBy('id')->pluck('claim_stub_number')->all();
        $year = now()->year;

        $this->assertSame([
            "LND-{$year}-00001",
            "LND-{$year}-00002",
            "LND-{$year}-00003",
        ], $stubs);
    }

    public function test_inactive_category_cannot_be_used_to_create_order(): void
    {
        $staff = User::factory()->staff()->create();
        $inactiveCategory = Category::factory()->inactive()->create();

        $response = $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Juan',
            'customer_contact' => '09171234567',
            'customer_address' => 'Address',
            'category_id' => $inactiveCategory->id,
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_editing_category_preserves_historical_order_snapshots(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create([
            'name' => 'Delicate Clothes',
            'price_per_kg' => 75.00,
        ]);

        $this->actingAs($admin)->post(route('orders.store'), [
            'customer_name' => 'Maria',
            'customer_contact' => '09175551234',
            'customer_address' => '456 Rizal St',
            'category_id' => $category->id,
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($admin)->put(route('categories.update', $category), [
            'name' => 'Premium Delicates',
            'price_per_kg' => 110.00,
            'description' => 'Updated rate',
            'is_active' => '1',
        ])->assertRedirect(route('categories.index'));

        $order->refresh();
        $this->assertSame('Delicate Clothes', $order->category_name_snapshot);
        $this->assertEquals('75.00', $order->price_per_kg);
        $this->assertEquals('150.00', $order->total_amount);
    }

    public function test_configurable_express_premium_modes_and_snapshot_preservation(): void
    {
        $admin = User::factory()->administrator()->create();
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);
        $pricingService = app(PricingSettingService::class);

        // Staff cannot update Express pricing
        $this->actingAs($staff)->put(route('settings.express-pricing.update'), [
            'express_premium_type' => ExpressPremiumType::Fixed->value,
            'express_premium_value' => 100.00,
        ])->assertForbidden();

        // Admin configures fixed flat fee (+₱60.00)
        $this->actingAs($admin)->put(route('settings.express-pricing.update'), [
            'express_premium_type' => ExpressPremiumType::Fixed->value,
            'express_premium_value' => 60.00,
        ])->assertRedirect(route('categories.index'));

        // Normal order pays zero Express premium
        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Normal Customer',
            'customer_contact' => '09170001001',
            'customer_address' => 'Addr 1',
            'category_id' => $category->id,
            'weight_kg' => 4.0,
            'priority' => OrderPriority::Normal->value,
        ])->assertRedirect();

        $normalOrder = Order::query()->where('customer_name', 'Normal Customer')->firstOrFail();
        $this->assertNull($normalOrder->express_premium_type);
        $this->assertEquals('0.00', $normalOrder->express_premium_amount);
        $this->assertEquals('200.00', $normalOrder->total_amount);

        // Express order gets +₱60.00 fixed fee (200 + 60 = 260)
        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Express Fixed Customer',
            'customer_contact' => '09170001002',
            'customer_address' => 'Addr 2',
            'category_id' => $category->id,
            'weight_kg' => 4.0,
            'priority' => OrderPriority::Express->value,
        ])->assertRedirect();

        $fixedOrder = Order::query()->where('customer_name', 'Express Fixed Customer')->firstOrFail();
        $this->assertSame(ExpressPremiumType::Fixed, $fixedOrder->express_premium_type);
        $this->assertEquals('60.00', $fixedOrder->express_premium_amount);
        $this->assertEquals('260.00', $fixedOrder->total_amount);

        // Admin changes Express pricing to per_kg (+₱15.00/kg)
        $this->actingAs($admin)->put(route('settings.express-pricing.update'), [
            'express_premium_type' => ExpressPremiumType::PerKg->value,
            'express_premium_value' => 15.00,
        ])->assertRedirect(route('categories.index'));

        $config = $pricingService->getExpressPremiumConfig();
        $this->assertSame(ExpressPremiumType::PerKg, $config['type']);
        $this->assertEquals(15.00, $config['value']);

        // New Express order gets +₱15/kg (4.0 * 50 + 4.0 * 15 = 260? Use 3.0 kg -> 150 + 45 = 195)
        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_name' => 'Express PerKg Customer',
            'customer_contact' => '09170001003',
            'customer_address' => 'Addr 3',
            'category_id' => $category->id,
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Express->value,
        ])->assertRedirect();

        $perKgOrder = Order::query()->where('customer_name', 'Express PerKg Customer')->firstOrFail();
        $this->assertSame(ExpressPremiumType::PerKg, $perKgOrder->express_premium_type);
        $this->assertEquals('45.00', $perKgOrder->express_premium_amount);
        $this->assertEquals('195.00', $perKgOrder->total_amount);

        // Previous Express order keeps its locked snapshot
        $fixedOrder->refresh();
        $this->assertSame(ExpressPremiumType::Fixed, $fixedOrder->express_premium_type);
        $this->assertEquals('60.00', $fixedOrder->express_premium_amount);
        $this->assertEquals('260.00', $fixedOrder->total_amount);
    }
}
