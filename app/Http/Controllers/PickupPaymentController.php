<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PickupPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $ordersQuery = Order::query()
            ->with(['category', 'queues'])
            ->where('status', OrderStatus::ReadyForPickup->value)
            ->orderBy('updated_at');

        if ($search !== '') {
            $ordersQuery->where(function ($query) use ($search): void {
                $query->where('claim_stub_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_contact', 'like', "%{$search}%");
            });
        }

        $orders = $ordersQuery->paginate(15)->withQueryString();

        $lostStubMatches = collect();
        $lostSearch = trim((string) $request->input('lost_search', ''));
        if ($lostSearch !== '') {
            $lostStubMatches = Order::query()
                ->where(function ($query) use ($lostSearch): void {
                    $query->where('claim_stub_number', 'like', "%{$lostSearch}%")
                        ->orWhere('customer_name', 'like', "%{$lostSearch}%")
                        ->orWhere('customer_contact', 'like', "%{$lostSearch}%");
                })
                ->latest('id')
                ->limit(10)
                ->get();
        }

        return view('pickup.index', compact('orders', 'search', 'lostSearch', 'lostStubMatches'));
    }

    public function showPaymentRelease(Order $order): View
    {
        $order->load([
            'category',
            'user',
            'queues' => fn ($query) => $query->orderBy('id'),
            'orderStatusHistories' => fn ($query) => $query->with('user')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        $paymentMethods = PaymentMethod::cases();

        return view('pickup.payment-release', compact('order', 'paymentMethods'));
    }

    public function recordPayment(RecordPaymentRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validated();
        $method = PaymentMethod::from($validated['payment_method']);
        $amountPaid = (float) $validated['amount_paid'];

        try {
            if ($request->boolean('release_immediately')) {
                $orderService->payAndRelease($order, $method, $amountPaid, $request->user());
                $message = "Full payment recorded and laundry {$order->claim_stub_number} released.";
            } else {
                $orderService->recordPayment($order, $method, $amountPaid, $request->user());
                $message = "Full payment recorded for {$order->claim_stub_number}. You may now release the laundry.";
            }
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['payment' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.payment-release', $order)
            ->with('success', $message);
    }

    public function release(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        try {
            $orderService->releaseLaundry($order, $request->user());
        } catch (DomainException $exception) {
            return back()
                ->withErrors(['release' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.payment-release', $order)
            ->with('success', "Laundry {$order->claim_stub_number} has been released and marked Completed.");
    }
}
