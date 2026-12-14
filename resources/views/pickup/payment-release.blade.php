@extends('layouts.app')

@section('title', "Payment & Release — {$order->claim_stub_number}")
@section('page-title', "Payment & Release — {$order->claim_stub_number}")

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('pickup.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Ready for Pickup
            </a>
            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-primary btn-sm">
                Order Details
            </a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $order->displayStatusBadgeClass() }} fs-6">{{ $order->displayStatusLabel() }}</span>
            <span class="badge {{ $order->payment_status->badgeClass() }} fs-6">{{ $order->payment_status->label() }}</span>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="wt-card p-4 h-100">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Claim &amp; Customer Verification</h2>
                <dl class="row mb-0">
                    <dt class="col-5 text-muted">Claim Stub #</dt>
                    <dd class="col-7 fw-bold fs-5">{{ $order->claim_stub_number }}</dd>

                    <dt class="col-5 text-muted">Customer Name</dt>
                    <dd class="col-7 fw-semibold">{{ $order->customer_name }}</dd>

                    <dt class="col-5 text-muted">Contact Number</dt>
                    <dd class="col-7">{{ $order->customer_contact }}</dd>

                    <dt class="col-5 text-muted">Address</dt>
                    <dd class="col-7 small">{{ $order->customer_address }}</dd>

                    <dt class="col-5 text-muted">Category</dt>
                    <dd class="col-7">{{ $order->category_name_snapshot }}</dd>

                    <dt class="col-5 text-muted">Weight</dt>
                    <dd class="col-7">{{ number_format((float) $order->weight_kg, 2) }} kg</dd>

                    <dt class="col-5 text-muted">Priority</dt>
                    <dd class="col-7">
                        <span class="badge {{ $order->priority->badgeClass() }}">{{ $order->priority->label() }}</span>
                    </dd>

                    @if($order->hasExpressPremium())
                        <dt class="col-5 text-muted">Base Subtotal</dt>
                        <dd class="col-7">{{ $currency }}{{ number_format($order->baseSubtotal(), 2) }}</dd>

                        <dt class="col-5 text-muted">Express Premium ({{ $order->expressPremiumDescription() }})</dt>
                        <dd class="col-7 text-danger fw-medium">+{{ $currency }}{{ number_format((float) $order->express_premium_amount, 2) }}</dd>
                    @endif

                    <dt class="col-5 text-muted">Total Amount Due</dt>
                    <dd class="col-7 fw-bold fs-4 text-primary">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</dd>
                </dl>

                <hr>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('orders.claim-stub', $order) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-printer me-1"></i> Print Stub
                    </a>
                    <button type="button" class="btn btn-outline-warning text-dark btn-sm" data-bs-toggle="modal" data-bs-target="#lostStubVerifyModal">
                        <i class="bi bi-shield-exclamation me-1"></i> Lost Claim Stub Reprint
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            @if($order->status === \App\Enums\OrderStatus::Completed)
                <div class="wt-card p-4 border-success">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="wt-stat-icon bg-success text-white">
                            <i class="bi bi-check2-all"></i>
                        </span>
                        <div>
                            <h2 class="h5 fw-bold text-success mb-0">Order Paid &amp; Released</h2>
                            <div class="small text-muted">
                                Paid {{ $currency }}{{ number_format((float) $order->total_amount, 2) }} via {{ $order->payment_method?->label() }} on {{ $order->payment_date?->format('M d, Y h:i A') }}
                            </div>
                        </div>
                    </div>
                    <p class="small text-muted mb-3">
                        This laundry order has been completed and released to the customer. Duplicate payments and duplicate releases are blocked.
                    </p>
                    <a href="{{ route('orders.claim-stub', $order) }}" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-printer me-1"></i> Print Paid Receipt / Claim Stub
                    </a>
                </div>
            @elseif($order->status !== \App\Enums\OrderStatus::ReadyForPickup)
                <div class="wt-card p-4 border-danger">
                    <h2 class="h5 fw-bold text-danger mb-2">Payment &amp; Release Not Available</h2>
                    <p class="mb-0 text-muted">
                        Orders must be in <strong>Ready for Pickup</strong> status before payment can be accepted or laundry released.
                        Current status: <span class="badge {{ $order->displayStatusBadgeClass() }}">{{ $order->displayStatusLabel() }}</span>
                    </p>
                </div>
            @elseif(! $order->isPaid())
                <div class="wt-card p-4">
                    <h2 class="h5 fw-bold mb-1">Step 1: Collect Full Payment</h2>
                    <p class="text-muted small mb-4">
                        Full payment is required upon pickup before laundry can be released. Partial payments or downpayments are not allowed.
                    </p>

                    <form method="POST" action="{{ route('orders.pay', $order) }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-medium">Payment Method <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3">
                                @foreach($paymentMethods as $method)
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="payment_method"
                                            id="method_{{ $method->value }}"
                                            value="{{ $method->value }}"
                                            {{ old('payment_method', 'cash') === $method->value ? 'checked' : '' }}
                                            required
                                        >
                                        <label class="form-check-label fw-semibold" for="method_{{ $method->value }}">
                                            {{ $method->label() }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="amount_paid" class="form-label fw-medium">Amount Paid ({{ $currency }}) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.01"
                                min="{{ number_format((float) $order->total_amount, 2, '.', '') }}"
                                id="amount_paid"
                                name="amount_paid"
                                value="{{ old('amount_paid', number_format((float) $order->total_amount, 2, '.', '')) }}"
                                class="form-control @error('amount_paid') is-invalid @enderror"
                                required
                            >
                            <div class="form-text">Minimum required full payment: {{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</div>
                        </div>

                        <div class="form-check mb-4">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="release_immediately"
                                value="1"
                                id="release_immediately"
                                {{ old('release_immediately', '1') ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-medium" for="release_immediately">
                                Release laundry immediately after recording full payment
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-cash-coin me-1"></i> Record Full Payment
                        </button>
                    </form>
                </div>
            @else
                <div class="wt-card p-4 border-success">
                    <h2 class="h5 fw-bold text-success mb-2">Step 2: Release Laundry</h2>
                    <p class="small text-muted mb-3">
                        Full payment of <strong>{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</strong> was recorded via <strong>{{ $order->payment_method?->label() }}</strong> on {{ $order->payment_date?->format('M d, Y h:i A') }}.
                    </p>
                    <form method="POST" action="{{ route('orders.release', $order) }}">
                        @csrf
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-bag-check-fill me-1"></i> Confirm Laundry Release
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Lost Claim Stub Verification Modal -->
    <div class="modal fade" id="lostStubVerifyModal" tabindex="-1" aria-labelledby="lostStubVerifyModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('orders.reprint-claim-stub', $order) }}" class="modal-content">
                @csrf
                <input type="hidden" name="mode" value="lost_original">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="lostStubVerifyModalLabel">Lost Claim Stub Verification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Verify customer identity using their contact number ({{ $order->customer_contact }}) and address before reprinting <strong>{{ $order->claim_stub_number }}</strong> as <strong>REPRINT — LOST ORIGINAL</strong>.
                    </p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="identity_verified" value="1" id="verifyLostStub" required>
                        <label class="form-check-label fw-medium" for="verifyLostStub">
                            Customer identity verified.
                        </label>
                    </div>
                    <input type="text" name="verification_note" class="form-control form-control-sm" placeholder="Verification note (optional)">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold">Record &amp; Print Lost Stub</button>
                </div>
            </form>
        </div>
    </div>
@endsection
