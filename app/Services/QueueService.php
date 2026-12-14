<?php

namespace App\Services;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Queue;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QueueService
{
    /**
     * Create the initial Washing queue record for a newly created order.
     */
    public function createInitialWashingQueue(Order $order): Queue
    {
        return $this->createStageQueue($order, QueueStage::Washing);
    }

    /**
     * Start processing a waiting queue entry.
     */
    public function startStage(Queue $queue, User $actor): Queue
    {
        return DB::transaction(function () use ($queue, $actor): Queue {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOrder = Order::query()
                ->whereKey($lockedQueue->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status->isTerminal() || $lockedOrder->status === OrderStatus::ReadyForPickup) {
                throw new DomainException('This order cannot be processed in its current status.');
            }

            if ($lockedQueue->status !== QueueStatus::Waiting) {
                throw new DomainException('Only waiting queue entries can be started.');
            }

            $oldStatus = $lockedOrder->status->value;
            $newOrderStatus = $lockedQueue->stage->toOrderStatus();

            $lockedQueue->update([
                'status' => QueueStatus::Processing,
                'started_at' => now(),
            ]);

            $lockedOrder->update([
                'status' => $newOrderStatus,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => $newOrderStatus->value,
                'remarks' => sprintf(
                    '%s started (Queue %s).',
                    $lockedQueue->stage->label(),
                    $lockedQueue->formattedNumber()
                ),
            ]);

            return $lockedQueue->fresh('order');
        });
    }

    /**
     * Finish a currently processing queue stage and move to the next stage or Ready for Pickup.
     */
    public function finishStage(Queue $queue, User $actor): Queue
    {
        return DB::transaction(function () use ($queue, $actor): Queue {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOrder = Order::query()
                ->whereKey($lockedQueue->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status->isTerminal() || $lockedOrder->status === OrderStatus::ReadyForPickup) {
                throw new DomainException('This order cannot be updated in its current status.');
            }

            if ($lockedQueue->status !== QueueStatus::Processing) {
                throw new DomainException('Only entries currently being processed can be finished.');
            }

            $oldStatus = $lockedOrder->status->value;

            $lockedQueue->update([
                'status' => QueueStatus::Completed,
                'completed_at' => now(),
            ]);

            $nextStage = $lockedQueue->stage->next();

            if ($nextStage !== null) {
                $nextQueue = $this->createStageQueue($lockedOrder, $nextStage);
                $newOrderStatus = $nextStage->toOrderStatus();

                $lockedOrder->update([
                    'status' => $newOrderStatus,
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $actor->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newOrderStatus->value,
                    'remarks' => sprintf(
                        '%s completed; moved to %s queue (%s).',
                        $lockedQueue->stage->label(),
                        $nextStage->label(),
                        $nextQueue->formattedNumber()
                    ),
                ]);
            } else {
                $lockedOrder->update([
                    'status' => OrderStatus::ReadyForPickup,
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $actor->id,
                    'old_status' => $oldStatus,
                    'new_status' => OrderStatus::ReadyForPickup->value,
                    'remarks' => 'Folding completed; order is now Ready for Pickup.',
                ]);
            }

            return $lockedQueue->fresh('order');
        });
    }

    /**
     * Retrieve active queue data organized by stage and priority in FIFO order.
     *
     * @return array<string, array<string, Collection<int, Queue>>>
     */
    public function getBoardData(): array
    {
        $activeQueues = Queue::query()
            ->with('order')
            ->active()
            ->orderByRaw("CASE WHEN status = 'processing' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $board = [];

        foreach (QueueStage::cases() as $stage) {
            $stageQueues = $activeQueues->where('stage', $stage);

            $board[$stage->value] = [
                OrderPriority::Normal->value => $stageQueues->where('priority', OrderPriority::Normal)->values(),
                OrderPriority::Express->value => $stageQueues->where('priority', OrderPriority::Express)->values(),
            ];
        }

        return $board;
    }

    /**
     * Create a waiting queue entry for the specified stage without duplicating active entries.
     */
    private function createStageQueue(Order $order, QueueStage $stage): Queue
    {
        $duplicateActiveExists = Queue::query()
            ->where('order_id', $order->id)
            ->where('stage', $stage->value)
            ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Processing->value])
            ->lockForUpdate()
            ->exists();

        if ($duplicateActiveExists) {
            throw new DomainException(sprintf(
                'Order %s already has an active %s queue entry.',
                $order->claim_stub_number,
                $stage->label()
            ));
        }

        $queueNumber = $this->nextQueueNumber($stage, $order->priority);

        return Queue::query()->create([
            'order_id' => $order->id,
            'stage' => $stage,
            'priority' => $order->priority,
            'queue_number' => $queueNumber,
            'status' => QueueStatus::Waiting,
        ]);
    }

    /**
     * Compute the next sequential queue number for the given stage, priority, and date.
     */
    private function nextQueueNumber(QueueStage $stage, OrderPriority $priority): int
    {
        $maxNumber = Queue::query()
            ->where('stage', $stage->value)
            ->where('priority', $priority->value)
            ->whereDate('created_at', today())
            ->lockForUpdate()
            ->max('queue_number');

        return ((int) $maxNumber) + 1;
    }
}
