@extends('layouts.app')

@section('title', 'Order Management')
@section('page-title', 'Order Management')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="wt-card p-3 mb-4">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4 col-lg-3">
                <label for="search" class="form-label small fw-medium mb-1">Search</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control form-control-sm"
                    placeholder="Stub #, customer name, or contact"
                >
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="status" class="form-label small fw-medium mb-1">Order Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="payment_status" class="form-label small fw-medium mb-1">Payment</label>
                <select id="payment_status" name="payment_status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($paymentStatuses as $paymentStatus)
                        <option value="{{ $paymentStatus->value }}" {{ request('payment_status') === $paymentStatus->value ? 'selected' : '' }}>
                            {{ $paymentStatus->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-1">
                <label for="priority" class="form-label small fw-medium mb-1">Priority</label>
                <select id="priority" name="priority" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($priorities as $priority)
                        <option value="{{ $priority->value }}" {{ request('priority') === $priority->value ? 'selected' : '' }}>
                            {{ $priority->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="category_id" class="form-label small fw-medium mb-1">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-1">
                <label for="date_from" class="form-label small fw-medium mb-1">From</label>
                <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-1">
                <label for="date_to" class="form-label small fw-medium mb-1">To</label>
                <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
            </div>

            <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i> Apply Filters
                    </button>
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
                <a href="{{ route('orders.create') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Create Order
                </a>
            </div>
        </form>
    </div>

    <div class="wt-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Claim Stub</th>
                        <th>Customer</th>
                        <th>Category</th>
                        <th>Weight</th>
                        <th>Total</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Received</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('orders.show', $order) }}" class="fw-bold text-decoration-none">
                                    {{ $order->claim_stub_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $order->customer_name }}</div>
                                <small class="text-muted">{{ $order->customer_contact }}</small>
                            </td>
                            <td>{{ $order->category_name_snapshot }}</td>
                            <td>{{ number_format((float) $order->weight_kg, 2) }} kg</td>
                            <td class="fw-semibold">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $order->priority->badgeClass() }}">
                                    {{ $order->priority->label() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $order->displayStatusBadgeClass() }}">
                                    {{ $order->displayStatusLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $order->payment_status->badgeClass() }}">
                                    {{ $order->payment_status->label() }}
                                </span>
                            </td>
                            <td>
                                <div class="small">{{ $order->created_at->format('M d, Y') }}</div>
                                <small class="text-muted">{{ $order->created_at->format('h:i A') }}</small>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-primary" title="Order Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('orders.claim-stub', $order) }}" class="btn btn-outline-secondary" title="Print Claim Stub">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="{{ route('orders.sticker', $order) }}" class="btn btn-outline-secondary" title="Print Sticker">
                                        <i class="bi bi-tag"></i>
                                    </a>
                                    @if($order->isReadyForPickup())
                                        <a href="{{ route('orders.payment-release', $order) }}" class="btn btn-warning text-dark" title="Payment & Release">
                                            <i class="bi bi-cash-stack"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No matching laundry orders found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="p-3 border-top">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
