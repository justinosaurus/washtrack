@extends('layouts.app')

@section('title', 'Ready for Pickup')
@section('page-title', 'Ready for Pickup')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="wt-card p-3 mb-4">
        <form method="GET" action="{{ route('pickup.index') }}" class="row g-2 align-items-end">
            <div class="col-md-8 col-lg-6">
                <label for="search" class="form-label small fw-medium mb-1">Search Ready Orders</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    class="form-control form-control-sm"
                    placeholder="Claim stub number, customer name, or contact number"
                >
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i> Search
                </button>
                <a href="{{ route('pickup.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="wt-card mb-4">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Orders Ready for Pickup</h2>
            <span class="badge badge-status-ready">{{ $orders->total() }} ready</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Claim Stub</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Category</th>
                        <th>Weight</th>
                        <th>Total Due</th>
                        <th>Priority</th>
                        <th>Payment</th>
                        <th>Completed</th>
                        <th class="text-end">Action</th>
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
                            <td class="fw-medium">{{ $order->customer_name }}</td>
                            <td>{{ $order->customer_contact }}</td>
                            <td>{{ $order->category_name_snapshot }}</td>
                            <td>{{ number_format((float) $order->weight_kg, 2) }} kg</td>
                            <td class="fw-bold text-primary">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $order->priority->badgeClass() }}">{{ $order->priority->label() }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                            </td>
                            <td class="small text-muted">{{ $order->updated_at->format('M d, Y h:i A') }}</td>
                            <td class="text-end">
                                <a href="{{ route('orders.payment-release', $order) }}" class="btn btn-sm btn-success">
                                    <i class="bi bi-cash-stack me-1"></i> Payment &amp; Release
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No orders are currently Ready for Pickup.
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

    <!-- Lost Claim Stub Controlled Lookup -->
    <div class="wt-card p-4">
        <h2 class="h6 fw-bold mb-1">
            <i class="bi bi-shield-exclamation text-warning me-1"></i> Lost Claim Stub Lookup &amp; Verification
        </h2>
        <p class="text-muted small mb-3">
            If a customer lost their claim stub, search by customer name, contact number, or stub reference to verify their identity and issue a <strong>REPRINT — LOST ORIGINAL</strong> stub. Laundry still requires Ready for Pickup status and full payment before release.
        </p>

        <form method="GET" action="{{ route('pickup.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-6">
                <label for="lost_search" class="form-label small fw-medium mb-1">Find Customer Order</label>
                <input
                    type="text"
                    id="lost_search"
                    name="lost_search"
                    value="{{ $lostSearch }}"
                    class="form-control form-control-sm"
                    placeholder="Enter customer name, contact number, or stub number"
                >
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-warning text-dark btn-sm fw-medium">
                    <i class="bi bi-search me-1"></i> Lookup Order
                </button>
            </div>
        </form>

        @if($lostSearch !== '')
            @if($lostStubMatches->isEmpty())
                <div class="text-muted small">No orders found matching "{{ $lostSearch }}".</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Claim Stub</th>
                                <th>Customer</th>
                                <th>Contact &amp; Address</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lostStubMatches as $match)
                                <tr>
                                    <td class="fw-bold">{{ $match->claim_stub_number }}</td>
                                    <td>{{ $match->customer_name }}</td>
                                    <td class="small">
                                        <div>{{ $match->customer_contact }}</div>
                                        <div class="text-muted">{{ $match->customer_address }}</div>
                                    </td>
                                    <td><span class="badge {{ $match->displayStatusBadgeClass() }}">{{ $match->displayStatusLabel() }}</span></td>
                                    <td><span class="badge {{ $match->payment_status->badgeClass() }}">{{ $match->payment_status->label() }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('orders.show', $match) }}" class="btn btn-outline-primary btn-sm">
                                            Verify &amp; Reprint
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
@endsection
