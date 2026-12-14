<?php

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('claim_stub_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('category_name_snapshot');
            $table->string('customer_name')->index();
            $table->string('customer_contact', 60)->index();
            $table->text('customer_address');
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('price_per_kg', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->string('priority', 20)->default(OrderPriority::Normal->value)->index();
            $table->string('status', 30)->default(OrderStatus::Pending->value)->index();
            $table->string('payment_status', 20)->default(PaymentStatus::Unpaid->value)->index();
            $table->string('payment_method', 30)->nullable();
            $table->timestamp('payment_date')->nullable()->index();
            $table->date('estimated_pickup_date')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
