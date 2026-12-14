<?php

namespace App\Models;

use App\Enums\ExpressPremiumType;
use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'claim_stub_number',
    'user_id',
    'category_id',
    'category_name_snapshot',
    'customer_name',
    'customer_contact',
    'customer_address',
    'weight_kg',
    'price_per_kg',
    'express_premium_type',
    'express_premium_rate',
    'express_premium_amount',
    'total_amount',
    'priority',
    'status',
    'payment_status',
    'payment_method',
    'payment_date',
    'estimated_pickup_date',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'express_premium_type' => ExpressPremiumType::class,
            'express_premium_rate' => 'decimal:2',
            'express_premium_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'priority' => OrderPriority::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_date' => 'datetime',
            'estimated_pickup_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * User who registered the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Category selected when creating the order (nullable).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Queue records across Washing, Drying, and Folding stages.
     *
     * @return HasMany<Queue, $this>
     */
    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class, 'order_id');
    }

    /**
     * Chronological status history entries for this order.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function orderStatusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    /**
     * User who cancelled the order, if cancelled.
     *
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Retrieve the currently active queue record (waiting or processing).
     */
    public function activeQueue(): ?Queue
    {
        if ($this->relationLoaded('queues')) {
            return $this->queues
                ->first(fn (Queue $queue) => in_array($queue->status, [QueueStatus::Waiting, QueueStatus::Processing], true));
        }

        return $this->queues()
            ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Processing->value])
            ->latest('id')
            ->first();
    }

    /**
     * Determine whether the given user is allowed to cancel this order.
     */
    public function canBeCancelledBy(User $user): bool
    {
        if (in_array($this->status, [OrderStatus::ReadyForPickup, OrderStatus::Completed, OrderStatus::Cancelled], true)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ($this->status !== OrderStatus::Pending) {
            return false;
        }

        $washingQueue = $this->queues()
            ->where('stage', QueueStage::Washing->value)
            ->first();

        return $washingQueue !== null && $washingQueue->status === QueueStatus::Waiting;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function isReadyForPickup(): bool
    {
        return $this->status === OrderStatus::ReadyForPickup;
    }

    public function baseSubtotal(): float
    {
        return round((float) $this->weight_kg * (float) $this->price_per_kg, 2);
    }

    public function hasExpressPremium(): bool
    {
        return (float) $this->express_premium_amount > 0;
    }

    public function expressPremiumDescription(): ?string
    {
        if (! $this->hasExpressPremium() || $this->express_premium_type === null) {
            return null;
        }

        return $this->express_premium_type->formatBadge(
            (float) $this->express_premium_rate,
            (string) config('washtrack.currency_symbol', '₱')
        );
    }

    public function displayStatusLabel(): string
    {
        $activeQueue = $this->activeQueue();

        if ($activeQueue !== null && in_array($this->status, [OrderStatus::Drying, OrderStatus::Folding], true)) {
            return sprintf('%s (%s)', $this->status->label(), $activeQueue->status->label());
        }

        return $this->status->label();
    }

    public function displayStatusBadgeClass(): string
    {
        $activeQueue = $this->activeQueue();

        if ($activeQueue !== null && $activeQueue->status === QueueStatus::Waiting) {
            return 'badge-status-waiting';
        }

        return $this->status->badgeClass();
    }
}
