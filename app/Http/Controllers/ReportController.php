<?php

namespace App\Http\Controllers;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $dateFrom = (string) $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->input('date_to', now()->toDateString());

        $fromDate = Carbon::parse($dateFrom)->startOfDay();
        $toDate = Carbon::parse($dateTo)->endOfDay();

        if ($fromDate->greaterThan($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
            $dateFrom = $fromDate->toDateString();
            $dateTo = $toDate->toDateString();
        }

        $categoryId = $request->input('category_id');
        $priority = $request->input('priority');
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');

        $applyAttributeFilters = static function (Builder $query) use ($categoryId, $priority, $status, $paymentStatus): Builder {
            if ($categoryId !== null && $categoryId !== '') {
                $query->where('category_id', $categoryId);
            }

            if ($priority !== null && $priority !== '') {
                $query->where('priority', $priority);
            }

            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }

            if ($paymentStatus !== null && $paymentStatus !== '') {
                $query->where('payment_status', $paymentStatus);
            }

            return $query;
        };

        $ordersInRange = $applyAttributeFilters(
            Order::query()
                ->with(['user', 'cancelledBy'])
                ->whereBetween('created_at', [$fromDate, $toDate])
        )->orderByDesc('created_at')->get();

        $paidOrdersInRange = $applyAttributeFilters(
            Order::query()
                ->where('payment_status', PaymentStatus::Paid->value)
                ->whereBetween('payment_date', [$fromDate, $toDate])
        )->get();

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($ordersInRange, $dateFrom, $dateTo);
        }

        $summary = [
            'total_orders' => $ordersInRange->count(),
            'normal_orders' => $ordersInRange->where('priority', OrderPriority::Normal)->count(),
            'express_orders' => $ordersInRange->where('priority', OrderPriority::Express)->count(),
            'completed_orders' => $ordersInRange->where('status', OrderStatus::Completed)->count(),
            'cancelled_orders' => $ordersInRange->where('status', OrderStatus::Cancelled)->count(),
            'ready_for_pickup_orders' => $ordersInRange->where('status', OrderStatus::ReadyForPickup)->count(),
            'paid_orders' => $ordersInRange->where('payment_status', PaymentStatus::Paid)->count(),
            'unpaid_orders' => $ordersInRange->where('payment_status', PaymentStatus::Unpaid)->count(),
            'revenue_collected' => (float) $paidOrdersInRange->sum('total_amount'),
        ];

        $categoryBreakdown = $ordersInRange
            ->groupBy('category_name_snapshot')
            ->map(function ($group, string $categoryName): array {
                return [
                    'category_name' => $categoryName,
                    'order_count' => $group->count(),
                    'total_weight' => (float) $group->sum('weight_kg'),
                    'paid_revenue' => (float) $group->where('payment_status', PaymentStatus::Paid)->sum('total_amount'),
                ];
            })
            ->sortByDesc('order_count')
            ->values();

        $dailyOrders = $ordersInRange
            ->groupBy(fn (Order $order): string => $order->created_at->toDateString())
            ->map(function ($group, string $date) use ($paidOrdersInRange): array {
                $paidOnDate = $paidOrdersInRange->filter(
                    fn (Order $order): bool => $order->payment_date !== null && $order->payment_date->toDateString() === $date
                );

                return [
                    'date' => $date,
                    'orders_count' => $group->count(),
                    'normal_count' => $group->where('priority', OrderPriority::Normal)->count(),
                    'express_count' => $group->where('priority', OrderPriority::Express)->count(),
                    'completed_count' => $group->where('status', OrderStatus::Completed)->count(),
                    'cancelled_count' => $group->where('status', OrderStatus::Cancelled)->count(),
                    'revenue' => (float) $paidOnDate->sum('total_amount'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        $cancelledRecords = $ordersInRange
            ->where('status', OrderStatus::Cancelled)
            ->values();

        $categories = Category::query()->orderBy('name')->get();
        $priorities = OrderPriority::cases();
        $statuses = OrderStatus::cases();
        $paymentStatuses = PaymentStatus::cases();

        return view('reports.index', compact(
            'dateFrom',
            'dateTo',
            'summary',
            'categoryBreakdown',
            'dailyOrders',
            'ordersInRange',
            'cancelledRecords',
            'categories',
            'priorities',
            'statuses',
            'paymentStatuses'
        ));
    }

    /**
     * Stream a CSV export of orders in the selected report range.
     *
     * @param  Collection<int, Order>  $orders
     */
    private function exportCsv($orders, string $dateFrom, string $dateTo): StreamedResponse
    {
        $filename = "washtrack-report-{$dateFrom}-to-{$dateTo}.csv";

        return response()->streamDownload(function () use ($orders): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Claim Stub',
                'Customer Name',
                'Contact',
                'Category',
                'Weight (kg)',
                'Price/kg',
                'Total Amount',
                'Priority',
                'Status',
                'Payment Status',
                'Payment Method',
                'Payment Date',
                'Date Received',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->claim_stub_number,
                    $order->customer_name,
                    $order->customer_contact,
                    $order->category_name_snapshot,
                    number_format((float) $order->weight_kg, 2, '.', ''),
                    number_format((float) $order->price_per_kg, 2, '.', ''),
                    number_format((float) $order->total_amount, 2, '.', ''),
                    $order->priority->label(),
                    $order->status->label(),
                    $order->payment_status->label(),
                    $order->payment_method?->label() ?? '',
                    $order->payment_date?->format('Y-m-d H:i:s') ?? '',
                    $order->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
