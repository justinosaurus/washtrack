<?php

namespace App\Models;

use App\Enums\OrderPriority;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'stage',
    'priority',
    'queue_number',
    'status',
    'started_at',
    'completed_at',
])]
class Queue extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => QueueStage::class,
            'priority' => OrderPriority::class,
            'status' => QueueStatus::class,
            'queue_number' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * The order associated with this queue record.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Scope query to active queue entries (waiting or processing).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            QueueStatus::Waiting->value,
            QueueStatus::Processing->value,
        ]);
    }

    public function formattedNumber(): string
    {
        return sprintf(
            '%s%s-%03d',
            $this->stage->shortCode(),
            $this->priority->shortCode(),
            $this->queue_number
        );
    }

    public function isWaiting(): bool
    {
        return $this->status === QueueStatus::Waiting;
    }

    public function isProcessing(): bool
    {
        return $this->status === QueueStatus::Processing;
    }
}
