<?php

use App\Enums\OrderPriority;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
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
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('stage', 20)->default(QueueStage::Washing->value);
            $table->string('priority', 20)->default(OrderPriority::Normal->value);
            $table->unsignedInteger('queue_number');
            $table->string('status', 20)->default(QueueStatus::Waiting->value);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['stage', 'priority', 'status', 'created_at']);
            $table->index(['order_id', 'stage', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
