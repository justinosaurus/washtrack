<?php

namespace Tests\Feature;

use App\Enums\OrderPriority;
use App\Models\Category;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimStubAndStickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_stub_and_sticker_display_required_information_and_unpaid_status(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['name' => 'Bedsheets', 'price_per_kg' => 60.00]);

        $order = app(OrderService::class)->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Mark Anthony',
            'customer_contact' => '09174445555',
            'customer_address' => '12 Sampaguita St',
            'weight_kg' => 3.5,
            'priority' => OrderPriority::Express->value,
        ], $staff);

        $stubResponse = $this->actingAs($staff)->get(route('orders.claim-stub', $order));
        $stubResponse->assertOk();
        $stubResponse->assertSee($order->claim_stub_number);
        $stubResponse->assertSee('Mark Anthony');
        $stubResponse->assertSee('Bedsheets');
        $stubResponse->assertSee('UNPAID');
        $stubResponse->assertSee('Express');
        $stubResponse->assertSee('Express Premium');
        $stubResponse->assertSee('262.50');

        $stickerResponse = $this->actingAs($staff)->get(route('orders.sticker', $order));
        $stickerResponse->assertOk();
        $stickerResponse->assertSee($order->claim_stub_number);
        $stickerResponse->assertSee('Mark Anthony');
        $stickerResponse->assertSee('Bedsheets');
        $stickerResponse->assertSee('3.50 kg');
        $stickerResponse->assertSee('Express');
    }

    public function test_lost_claim_stub_reprint_requires_verification_keeps_same_number_and_logs_history(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['price_per_kg' => 45.00]);

        $order = app(OrderService::class)->createOrder([
            'category_id' => $category->id,
            'customer_name' => 'Lost Stub Customer',
            'customer_contact' => '09172223333',
            'customer_address' => '99 Sunset Blvd',
            'weight_kg' => 2.0,
            'priority' => OrderPriority::Normal->value,
        ], $staff);

        $originalStub = $order->claim_stub_number;

        // Missing identity_verified fails validation
        $this->actingAs($staff)->post(route('orders.reprint-claim-stub', $order), [
            'mode' => 'lost_original',
        ])->assertSessionHasErrors('identity_verified');

        // Verified reprint succeeds, keeps original stub, displays REPRINT — LOST ORIGINAL
        $reprintResponse = $this->actingAs($staff)
            ->followingRedirects()
            ->post(route('orders.reprint-claim-stub', $order), [
                'mode' => 'lost_original',
                'identity_verified' => '1',
                'verification_note' => 'Verified contact number and ID',
            ]);

        $reprintResponse->assertOk();
        $reprintResponse->assertSee('REPRINT — LOST ORIGINAL');
        $reprintResponse->assertSee($originalStub);

        $this->assertSame($originalStub, $order->fresh()->claim_stub_number);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $staff->id,
        ]);
    }
}
