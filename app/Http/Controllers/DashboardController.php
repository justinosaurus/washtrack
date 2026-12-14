<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QueueStage;
use App\Enums\QueueStatus;
use App\Models\Order;
use App\Models\Queue;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();

        $washingWaiting = Queue::query()->where('stage', QueueStage::Washing->value)->where('status', QueueStatus::Waiting->value)->count();
        $washingProcessing = Queue::query()->where('stage', QueueStage::Washing->value)->where('status', QueueStatus::Processing->value)->count();

        $dryingWaiting = Queue::query()->where('stage', QueueStage::Drying->value)->where('status', QueueStatus::Waiting->value)->count();
        $dryingProcessing = Queue::query()->where('stage', QueueStage::Drying->value)->where('status', QueueStatus::Processing->value)->count();

        $foldingWaiting = Queue::query()->where('stage', QueueStage::Folding->value)->where('status', QueueStatus::Waiting->value)->count();
        $foldingProcessing = Queue::query()->where('stage', QueueStage::Folding->value)->where('status', QueueStatus::Processing->value)->count();

        $stats = [
            'orders_today' => Order::query()->whereDate('created_at', $today)->count(),
            'washing_total' => $washingWaiting + $washingProcessing,
            'washing_waiting' => $washingWaiting,
            'washing_processing' => $washingProcessing,
            'drying_total' => $dryingWaiting + $dryingProcessing,
            'drying_waiting' => $dryingWaiting,
            'drying_processing' => $dryingProcessing,
            'folding_total' => $foldingWaiting + $foldingProcessing,
            'folding_waiting' => $foldingWaiting,
            'folding_processing' => $foldingProcessing,
            'ready_for_pickup' => Order::query()->where('status', OrderStatus::ReadyForPickup->value)->count(),
            'completed_orders' => Order::query()->where('status', OrderStatus::Completed->value)->count(),
            'cancelled_orders' => Order::query()->where('status', OrderStatus::Cancelled->value)->count(),
            'revenue_today' => (float) Order::query()
                ->where('payment_status', PaymentStatus::Paid->value)
                ->whereDate('payment_date', $today)
                ->sum('total_amount'),
        ];

        $recentOrders = Order::query()
            ->with(['user', 'queues'])
            ->latest('id')
            ->limit(8)
            ->get();

        $readyOrders = Order::query()
            ->where('status', OrderStatus::ReadyForPickup->value)
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact('stats', 'recentOrders', 'readyOrders'));
    }
}
