<?php

namespace Database\Factories;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $weight = fake()->randomFloat(2, 2, 15);
        $price = fake()->randomFloat(2, 40, 90);

        return [
            'claim_stub_number' => 'LND-'.now()->year.'-'.fake()->unique()->numerify('#####'),
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'category_name_snapshot' => 'Regular Laundry',
            'customer_name' => fake()->name(),
            'customer_contact' => '09'.fake()->numerify('#########'),
            'customer_address' => fake()->address(),
            'weight_kg' => $weight,
            'price_per_kg' => $price,
            'express_premium_type' => null,
            'express_premium_rate' => 0,
            'express_premium_amount' => 0,
            'total_amount' => round($weight * $price, 2),
            'priority' => OrderPriority::Normal,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => null,
            'payment_date' => null,
            'estimated_pickup_date' => now()->addDay()->toDateString(),
        ];
    }
}
