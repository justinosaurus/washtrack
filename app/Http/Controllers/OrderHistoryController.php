<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = OrderStatusHistory::query()
            ->with(['order', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('remarks', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($orderQuery) use ($search): void {
                        $orderQuery->where('claim_stub_number', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_contact', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            $query->where('new_status', $status);
        }

        if ($request->boolean('only_cancellations')) {
            $query->where('new_status', OrderStatus::Cancelled->value);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        $histories = $query->paginate(20)->withQueryString();
        $users = User::query()->orderBy('name')->get();
        $statuses = OrderStatus::cases();

        return view('history.index', compact('histories', 'users', 'statuses'));
    }
}
