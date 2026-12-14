<?php

namespace App\Services;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QueueStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private ClaimStubGenerator $claimStubGenerator,
        private QueueService $queueService,
        private PricingSettingService $pricingSettingService,
    ) {}

    /**
     * Create a new laundry order, calculate pricing server-side, queue it for Washing, and record history.
     *
     * @param  array{
     *     category_id: int|string,
     *     customer_name: string,
     *     customer_contact: string,
     *     customer_address: string,
     *     weight_kg: float|int|string,
     *     priority: string,
     *     estimated_pickup_date?: string|null
     * }  $data
     */
    public function createOrder(array $data, User $actor): Order
    {
        $attempts = 0;

        while (true) {
            $attempts++;

            try {
                return DB::transaction(function () use ($data, $actor): Order {
                    $category = Category::query()
                        ->whereKey($data['category_id'])
                        ->where('is_active', true)
                        ->first();

                    if ($category === null) {
                        throw new DomainException('Selected laundry category is invalid or inactive.');
                    }

                    $weightKg = round((float) $data['weight_kg'], 2);
                    if ($weightKg <= 0) {
                        throw new DomainException('Laundry weight must be greater than zero.');
                    }

                    $pricePerKg = round((float) $category->price_per_kg, 2);
                    if ($pricePerKg < 0) {
                        throw new DomainException('Category price per kilogram cannot be negative.');
                    }

                    $baseSubtotal = round($weightKg * $pricePerKg, 2);
                    $priority = OrderPriority::from($data['priority']);
                    $expressPremium = $this->pricingSettingService->calculateExpressPremium(
                        $priority,
                        $baseSubtotal,
                        $weightKg
                    );
                    $totalAmount = round($baseSubtotal + $expressPremium['amount'], 2);
                    $claimStubNumber = $this->claimStubGenerator->generateNextNumber();

                    $order = Order::query()->create([
                        'claim_stub_number' => $claimStubNumber,
                        'user_id' => $actor->id,
                        'category_id' => $category->id,
                        'category_name_snapshot' => $category->name,
                        'customer_name' => trim($data['customer_name']),
                        'customer_contact' => trim($data['customer_contact']),
                        'customer_address' => trim($data['customer_address']),
                        'weight_kg' => $weightKg,
                        'price_per_kg' => $pricePerKg,
                        'express_premium_type' => $expressPremium['type'],
                        'express_premium_rate' => $expressPremium['rate'],
                        'express_premium_amount' => $expressPremium['amount'],
                        'total_amount' => $totalAmount,
                        'priority' => $priority,
                        'status' => OrderStatus::Pending,
                        'payment_status' => PaymentStatus::Unpaid,
                        'payment_method' => null,
                        'payment_date' => null,
                        'estimated_pickup_date' => ! empty($data['estimated_pickup_date']) ? $data['estimated_pickup_date'] : null,
                    ]);

                    $washingQueue = $this->queueService->createInitialWashingQueue($order);

                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'user_id' => $actor->id,
                        'old_status' => null,
                        'new_status' => OrderStatus::Pending->value,
                        'remarks' => sprintf(
                            'Order created (%s) and added to Washing queue (%s).',
                            $order->claim_stub_number,
                            $washingQueue->formattedNumber()
                        ),
                    ]);

                    return $order->fresh(['category', 'user', 'queues', 'orderStatusHistories']);
                });
            } catch (QueryException $exception) {
                $isDuplicateStub = str_contains(strtolower($exception->getMessage()), 'claim_stub_number')
                    || in_array($exception->getCode(), ['23000', '23505'], true);

                if ($isDuplicateStub && $attempts < 3) {
                    continue;
                }

                throw $exception;
            }
        }
    }

    /**
     * Record full payment for a Ready for Pickup order.
     */
    public function recordPayment(Order $order, PaymentMethod $method, float $amountPaid, User $actor): Order
    {
        return DB::transaction(function () use ($order, $method, $amountPaid, $actor): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::ReadyForPickup) {
                throw new DomainException('Payment is only allowed when the order is Ready for Pickup.');
            }

            if ($lockedOrder->payment_status === PaymentStatus::Paid) {
                throw new DomainException('Payment has already been recorded for this order.');
            }

            $expectedCents = (int) round(((float) $lockedOrder->total_amount) * 100);
            $paidCents = (int) round($amountPaid * 100);

            if ($paidCents < $expectedCents) {
                throw new DomainException('Full payment is required. Partial payments or downpayments are not permitted.');
            }

            $lockedOrder->update([
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => $method,
                'payment_date' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $actor->id,
                'old_status' => $lockedOrder->status->value,
                'new_status' => $lockedOrder->status->value,
                'remarks' => sprintf(
                    'Full payment received via %s (%s%s).',
                    $method->label(),
                    config('washtrack.currency_symbol', '₱'),
                    number_format((float) $lockedOrder->total_amount, 2)
                ),
            ]);

            return $lockedOrder->fresh(['queues', 'orderStatusHistories']);
        });
    }

    /**
     * Release a fully paid Ready for Pickup order to the customer.
     */
    public function releaseLaundry(Order $order, User $actor): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === OrderStatus::Completed) {
                throw new DomainException('This laundry order has already been released.');
            }

            if ($lockedOrder->status !== OrderStatus::ReadyForPickup) {
                throw new DomainException('Only orders that are Ready for Pickup can be released.');
            }

            if ($lockedOrder->payment_status !== PaymentStatus::Paid) {
                throw new DomainException('Full payment must be completed before releasing laundry.');
            }

            $oldStatus = $lockedOrder->status->value;

            $lockedOrder->update([
                'status' => OrderStatus::Completed,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => OrderStatus::Completed->value,
                'remarks' => 'Laundry released to customer.',
            ]);

            return $lockedOrder->fresh(['queues', 'orderStatusHistories']);
        });
    }

    /**
     * Record full payment and immediately release the laundry in a single transaction.
     */
    public function payAndRelease(Order $order, PaymentMethod $method, float $amountPaid, User $actor): Order
    {
        return DB::transaction(function () use ($order, $method, $amountPaid, $actor): Order {
            $paidOrder = $this->recordPayment($order, $method, $amountPaid, $actor);

            return $this->releaseLaundry($paidOrder, $actor);
        });
    }

    /**
     * Cancel an order according to role and stage rules, preserving completed queue history.
     *
     * @throws AuthorizationException
     */
    public function cancelOrder(Order $order, string $reason, User $actor): Order
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($order, $trimmedReason, $actor): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedOrder->status, [
                OrderStatus::ReadyForPickup,
                OrderStatus::Completed,
                OrderStatus::Cancelled,
            ], true)) {
                throw new DomainException('Orders that are Ready for Pickup, Completed, or already Cancelled cannot be cancelled.');
            }

            if (! $lockedOrder->canBeCancelledBy($actor)) {
                throw new AuthorizationException('Staff members cannot cancel orders once processing has started.');
            }

            $oldStatus = $lockedOrder->status->value;

            $lockedOrder->queues()
                ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Processing->value])
                ->update(['status' => QueueStatus::Cancelled->value]);

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $trimmedReason,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => OrderStatus::Cancelled->value,
                'remarks' => 'Order cancelled: '.$trimmedReason,
            ]);

            return $lockedOrder->fresh(['queues', 'orderStatusHistories', 'cancelledBy']);
        });
    }

    /**
     * Record a claim stub reprint (standard or lost original) in order history.
     */
    public function recordClaimStubReprint(Order $order, string $mode, User $actor, ?string $verificationNote = null): void
    {
        $remarks = $mode === 'lost_original'
            ? 'Claim stub reprinted (REPRINT — LOST ORIGINAL). '.($verificationNote ? 'Verification: '.trim($verificationNote) : 'Customer identity verified via contact details.')
            : 'Claim stub reprinted.';

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'user_id' => $actor->id,
            'old_status' => $order->status->value,
            'new_status' => $order->status->value,
            'remarks' => $remarks,
        ]);
    }
}
