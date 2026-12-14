@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">Orders Today</div>
                        <div class="fs-3 fw-bold mt-1">{{ $stats['orders_today'] }}</div>
                        <div class="small text-muted">Received {{ today()->format('M d, Y') }}</div>
                    </div>
                    <span class="wt-stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-receipt"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">Revenue Today</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ $currency }}{{ number_format($stats['revenue_today'], 2) }}</div>
                        <div class="small text-muted">Paid orders today</div>
                    </div>
                    <span class="wt-stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-cash-coin"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">In Washing</div>
                        <div class="fs-3 fw-bold mt-1">{{ $stats['washing_total'] }}</div>
                        <div class="small text-muted">{{ $stats['washing_waiting'] }} waiting &middot; {{ $stats['washing_processing'] }} active</div>
                    </div>
                    <span class="wt-stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-water"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">In Drying</div>
                        <div class="fs-3 fw-bold mt-1">{{ $stats['drying_total'] }}</div>
                        <div class="small text-muted">{{ $stats['drying_waiting'] }} waiting &middot; {{ $stats['drying_processing'] }} active</div>
                    </div>
                    <span class="wt-stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-wind"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">In Folding</div>
                        <div class="fs-3 fw-bold mt-1">{{ $stats['folding_total'] }}</div>
                        <div class="small text-muted">{{ $stats['folding_waiting'] }} waiting &middot; {{ $stats['folding_processing'] }} active</div>
                    </div>
                    <span class="wt-stat-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-layers"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">Ready for Pickup</div>
                        <div class="fs-3 fw-bold mt-1" style="color: #ea580c;">{{ $stats['ready_for_pickup'] }}</div>
                        <div class="small text-muted">Awaiting customer claim</div>
                    </div>
                    <span class="wt-stat-icon" style="background-color: rgba(234, 88, 12, 0.12); color: #ea580c;">
                        <i class="bi bi-bag-check"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">Completed / Released</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ $stats['completed_orders'] }}</div>
                        <div class="small text-muted">All-time released</div>
                    </div>
                    <span class="wt-stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check2-circle"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-3">
            <div class="wt-stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-medium">Cancelled Orders</div>
                        <div class="fs-3 fw-bold text-danger mt-1">{{ $stats['cancelled_orders'] }}</div>
                        <div class="small text-muted">All-time cancelled</div>
                    </div>
                    <span class="wt-stat-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-x-circle"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="wt-card">
                <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="h6 mb-0 fw-semibold">Recent Laundry Orders</h2>
                    <div class="d-flex gap-2">
                        <a href="{{ route('queue.index') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-kanban me-1"></i> Open Queue
                        </a>
                        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">
                            View All
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Claim Stub</th>
                                <th>Customer</th>
                                <th>Category</th>
                                <th>Total</th>
                                <th>Priority</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">
                                            {{ $order->claim_stub_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div>{{ $order->customer_name }}</div>
                                        <small class="text-muted">{{ $order->customer_contact }}</small>
                                    </td>
                                    <td>
                                        <div>{{ $order->category_name_snapshot }}</div>
                                        <small class="text-muted">{{ number_format((float) $order->weight_kg, 2) }} kg</small>
                                    </td>
                                    <td class="fw-medium">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</td>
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
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No laundry orders yet. <a href="{{ route('orders.create') }}">Create the first order</a>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="wt-card h-100">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h2 class="h6 mb-0 fw-semibold">Ready for Pickup</h2>
                    <a href="{{ route('pickup.index') }}" class="btn btn-outline-secondary btn-sm">Manage</a>
                </div>
                <div class="p-3">
                    @forelse($readyOrders as $ready)
                        <div class="border rounded-3 p-2 mb-2 d-flex align-items-center justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $ready->claim_stub_number }}</div>
                                <div class="small text-muted text-truncate">{{ $ready->customer_name }} &middot; {{ $currency }}{{ number_format((float) $ready->total_amount, 2) }}</div>
                            </div>
                            <a href="{{ route('orders.payment-release', $ready) }}" class="btn btn-sm btn-warning text-dark fw-medium flex-shrink-0">
                                Pay / Release
                            </a>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No orders are currently waiting for customer pickup.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
