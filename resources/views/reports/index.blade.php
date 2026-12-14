@extends('layouts.app')

@section('title', 'Reports')
@section('page-title', 'Reports & Analytics')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="wt-card p-3 mb-4 no-print">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_from" class="form-label small fw-medium mb-1">From Date</label>
                <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_to" class="form-label small fw-medium mb-1">To Date</label>
                <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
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
            <div class="col-6 col-md-3 col-lg-2">
                <label for="priority" class="form-label small fw-medium mb-1">Priority</label>
                <select id="priority" name="priority" class="form-select form-select-sm">
                    <option value="">All Priorities</option>
                    @foreach($priorities as $priority)
                        <option value="{{ $priority->value }}" {{ request('priority') === $priority->value ? 'selected' : '' }}>
                            {{ $priority->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label small fw-medium mb-1">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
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

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i> Generate Report
                    </button>
                    <a href="{{ route('reports.index', ['date_from' => today()->toDateString(), 'date_to' => today()->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
                        Today
                    </a>
                    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">This Month</a>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-filetype-csv me-1"></i> Export CSV
                    </a>
                    <button type="button" class="btn btn-dark btn-sm" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> Print Report
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="d-none d-print-block mb-3">
        <h2 class="h4 fw-bold mb-0">{{ config('washtrack.shop_name') }} — Operations Report</h2>
        <div class="small text-muted">Period: {{ $dateFrom }} to {{ $dateTo }} &middot; Generated {{ now()->format('M d, Y h:i A') }}</div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-3">
            <div class="wt-card p-3 h-100">
                <div class="text-muted small">Total Orders</div>
                <div class="fs-3 fw-bold">{{ $summary['total_orders'] }}</div>
                <div class="small text-muted">Normal: {{ $summary['normal_orders'] }} &middot; Express: {{ $summary['express_orders'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="wt-card p-3 h-100">
                <div class="text-muted small">Revenue Collected</div>
                <div class="fs-3 fw-bold text-success">{{ $currency }}{{ number_format($summary['revenue_collected'], 2) }}</div>
                <div class="small text-muted">Paid orders in date range</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="wt-card p-3 h-100">
                <div class="text-muted small">Paid / Unpaid Orders</div>
                <div class="fs-4 fw-bold">
                    <span class="text-success">{{ $summary['paid_orders'] }}</span>
                    <span class="text-muted fw-normal">/</span>
                    <span class="text-secondary">{{ $summary['unpaid_orders'] }}</span>
                </div>
                <div class="small text-muted">Paid vs Unpaid</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="wt-card p-3 h-100">
                <div class="text-muted small">Order Outcomes</div>
                <div class="small mt-1">
                    <div>Completed: <strong class="text-success">{{ $summary['completed_orders'] }}</strong></div>
                    <div>Ready for Pickup: <strong style="color: #ea580c;">{{ $summary['ready_for_pickup_orders'] }}</strong></div>
                    <div>Cancelled: <strong class="text-danger">{{ $summary['cancelled_orders'] }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="wt-card h-100">
                <div class="p-3 border-bottom">
                    <h3 class="h6 fw-bold mb-0">Daily Orders &amp; Revenue Breakdown</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Orders</th>
                                <th>Normal / Express</th>
                                <th>Completed</th>
                                <th>Cancelled</th>
                                <th class="text-end">Revenue (Paid)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dailyOrders as $day)
                                <tr>
                                    <td class="fw-medium">{{ \Carbon\Carbon::parse($day['date'])->format('M d, Y') }}</td>
                                    <td>{{ $day['orders_count'] }}</td>
                                    <td>{{ $day['normal_count'] }} / {{ $day['express_count'] }}</td>
                                    <td>{{ $day['completed_count'] }}</td>
                                    <td>{{ $day['cancelled_count'] }}</td>
                                    <td class="text-end fw-semibold text-success">{{ $currency }}{{ number_format($day['revenue'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">No daily data in selected range.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wt-card h-100">
                <div class="p-3 border-bottom">
                    <h3 class="h6 fw-bold mb-0">Orders by Laundry Category</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Orders</th>
                                <th>Total Weight</th>
                                <th class="text-end">Paid Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categoryBreakdown as $row)
                                <tr>
                                    <td class="fw-medium">{{ $row['category_name'] }}</td>
                                    <td>{{ $row['order_count'] }}</td>
                                    <td>{{ number_format($row['total_weight'], 2) }} kg</td>
                                    <td class="text-end fw-semibold text-success">{{ $currency }}{{ number_format($row['paid_revenue'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No category data in selected range.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if($cancelledRecords->isNotEmpty())
        <div class="wt-card mb-4">
            <div class="p-3 border-bottom">
                <h3 class="h6 fw-bold text-danger mb-0">Cancellation Records in Range</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Claim Stub</th>
                            <th>Customer</th>
                            <th>Cancelled By</th>
                            <th>Cancelled At</th>
                            <th>Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cancelledRecords as $cancelled)
                            <tr>
                                <td><a href="{{ route('orders.show', $cancelled) }}" class="fw-semibold text-decoration-none">{{ $cancelled->claim_stub_number }}</a></td>
                                <td>{{ $cancelled->customer_name }}</td>
                                <td>{{ $cancelled->cancelledBy?->name ?? 'Unknown' }}</td>
                                <td class="small">{{ $cancelled->cancelled_at?->format('M d, Y h:i A') }}</td>
                                <td class="small">{{ $cancelled->cancellation_reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="wt-card">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h3 class="h6 fw-bold mb-0">Orders Detail ({{ $ordersInRange->count() }})</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Claim Stub</th>
                        <th>Customer</th>
                        <th>Category</th>
                        <th>Weight</th>
                        <th>Amount</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Received</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ordersInRange as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->claim_stub_number }}</a></td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->category_name_snapshot }}</td>
                            <td>{{ number_format((float) $order->weight_kg, 2) }} kg</td>
                            <td class="fw-medium">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td><span class="badge {{ $order->priority->badgeClass() }}">{{ $order->priority->label() }}</span></td>
                            <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            <td><span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span></td>
                            <td class="small text-muted">{{ $order->created_at->format('M d, Y h:i A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No orders match the selected report filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
