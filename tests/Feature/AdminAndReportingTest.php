<?php

namespace Tests\Feature;

use App\Enums\OrderPriority;
use App\Enums\PaymentMethod;
use App\Enums\QueueStage;
use App\Models\Category;
use App\Models\User;
use App\Services\OrderService;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_reports_count_revenue_strictly_from_paid_orders_by_payment_date(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create(['price_per_kg' => 100.00]);

        $orderService = app(OrderService::class);
        $queueService = app(QueueService::class);

        // Unpaid order (200.00) should NOT count toward revenue
        $orderService->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Unpaid Customer',
            'customer_contact' => '09170001111',
            'customer_address' => 'Addr 1',
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ], $admin);

        // Paid order (300.00 base + 25% Express = 375.00) created yesterday, paid today -> counts in today's revenue!
        $paidOrder = $orderService->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Paid Customer',
            'customer_contact' => '09170002222',
            'customer_address' => 'Addr 2',
            'weight_kg' => 3.0,
            'priority' => OrderPriority::Express->value,
        ], $admin);

        $paidOrder->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->save();

        foreach ([QueueStage::Washing, QueueStage::Drying, QueueStage::Folding] as $stage) {
            $queue = $paidOrder->queues()->where('stage', $stage->value)->firstOrFail();
            $queueService->startStage($queue, $admin);
            $queueService->finishStage($queue, $admin);
        }

        $orderService->payAndRelease($paidOrder->fresh(), PaymentMethod::Cash, (float) $paidOrder->total_amount, $admin);

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('375.00');

        $report = $this->actingAs($admin)->get(route('reports.index', [
            'date_from' => today()->toDateString(),
            'date_to' => today()->toDateString(),
        ]));
        $report->assertOk();
        $report->assertSee('375.00');
    }

    public function test_order_search_and_history_pages_render_correctly(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 50.00]);

        $order = app(OrderService::class)->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Searchable Customer',
            'customer_contact' => '09998887777',
            'customer_address' => 'Test St',
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ], $staff);

        $this->actingAs($staff)
            ->get(route('orders.index', ['search' => '09998887777']))
            ->assertOk()
            ->assertSee($order->claim_stub_number)
            ->assertSee('Searchable Customer');

        $this->actingAs($staff)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee($order->claim_stub_number);

        $this->actingAs($staff)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($staff->username);
    }

    public function test_database_seeder_creates_default_users_and_categories_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'role' => 'administrator',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'staff',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->assertGreaterThanOrEqual(3, Category::query()->where('is_active', true)->count());
        $this->assertDatabaseHas('settings', [
            'key' => 'express_premium_type',
            'value' => 'percentage',
        ]);
    }

    public function test_reports_csv_export_and_user_password_change_work(): void
    {
        $admin = User::factory()->administrator()->create(['password' => 'oldpass123']);
        $staff = User::factory()->staff()->create();

        $csvResponse = $this->actingAs($admin)->get(route('reports.index', ['export' => 'csv']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        // Admin resets staff password
        $this->actingAs($admin)->patch(route('users.reset-password', $staff), [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('users.index'));

        // User changes own password via profile
        $this->actingAs($admin)->put(route('profile.password'), [
            'current_password' => 'oldpass123',
            'password' => 'adminnew123',
            'password_confirmation' => 'adminnew123',
        ])->assertRedirect(route('profile.edit'));
    }
}
