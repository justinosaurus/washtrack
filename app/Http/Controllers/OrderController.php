<?php

namespace App\Http\Controllers;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\ReprintClaimStubRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PricingSettingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()
            ->with(['category', 'user', 'queues'])
            ->latest('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('claim_stub_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_contact', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $orders = $query->paginate(15)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();
        $statuses = OrderStatus::cases();
        $paymentStatuses = PaymentStatus::cases();
        $priorities = OrderPriority::cases();

        return view('orders.index', compact(
            'orders',
            'categories',
            'statuses',
            'paymentStatuses',
            'priorities'
        ));
    }

    public function create(PricingSettingService $pricingSettingService): View
    {
        $categories = Category::query()
            ->active()
            ->orderBy('name')
            ->get();

        $priorities = OrderPriority::cases();
        $expressPremium = $pricingSettingService->getExpressPremiumConfig();

        return view('orders.create', compact('categories', 'priorities', 'expressPremium'));
    }

    public function store(StoreOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        try {
            $order = $orderService->createOrder($request->validated(), $request->user());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['category_id' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Order {$order->claim_stub_number} has been created and queued for Washing.");
    }

    public function show(Request $request, Order $order): View
    {
        $order->load([
            'category',
            'user',
            'cancelledBy',
            'queues' => fn ($query) => $query->orderBy('id'),
            'orderStatusHistories' => fn ($query) => $query->with('user')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        $canCancel = $order->canBeCancelledBy($request->user());

        return view('orders.show', compact('order', 'canCancel'));
    }

    public function claimStub(Request $request, Order $order): View
    {
        $order->load('user');
        $mode = (string) $request->query('mode', 'original');
        if (! in_array($mode, ['original', 'standard', 'lost_original'], true)) {
            $mode = 'original';
        }

        return view('orders.print-claim-stub', compact('order', 'mode'));
    }

    public function reprintClaimStub(ReprintClaimStubRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validated();

        $orderService->recordClaimStubReprint(
            $order,
            $validated['mode'],
            $request->user(),
            $validated['verification_note'] ?? null
        );

        return redirect()
            ->route('orders.claim-stub', ['order' => $order, 'mode' => $validated['mode']])
            ->with('success', 'Claim stub reprint recorded in order history.');
    }

    public function sticker(Order $order): View
    {
        return view('orders.print-sticker', compact('order'));
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        try {
            $orderService->cancelOrder(
                $order,
                $request->validated('cancellation_reason'),
                $request->user()
            );
        } catch (DomainException $exception) {
            return back()
                ->withErrors(['cancellation_reason' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Order {$order->claim_stub_number} has been cancelled.");
    }
}
