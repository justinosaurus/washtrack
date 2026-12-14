@extends('layouts.app')

@section('title', "Order {$order->claim_stub_number}")
@section('page-title', "Order {$order->claim_stub_number}")

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Orders
            </a>
            <span class="badge {{ $order->displayStatusBadgeClass() }} fs-6">{{ $order->displayStatusLabel() }}</span>
            <span class="badge {{ $order->priority->badgeClass() }} fs-6">{{ $order->priority->label() }}</span>
            <span class="badge {{ $order->payment_status->badgeClass() }} fs-6">{{ $order->payment_status->label() }}</span>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('orders.claim-stub', $order) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Print Claim Stub
            </a>
            <a href="{{ route('orders.sticker', $order) }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-tag me-1"></i> Print Sticker
            </a>

            <form method="POST" action="{{ route('orders.reprint-claim-stub', $order) }}" class="d-inline">
                @csrf
                <input type="hidden" name="mode" value="standard">
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Reprint Stub
                </button>
            </form>

            <button type="button" class="btn btn-outline-warning text-dark btn-sm" data-bs-toggle="modal" data-bs-target="#lostStubModal">
                <i class="bi bi-shield-exclamation me-1"></i> Lost Claim Stub
            </button>

            @if($order->isReadyForPickup())
                <a href="{{ route('orders.payment-release', $order) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-bag-check me-1"></i> Payment &amp; Release
                </a>
            @endif

            @if($canCancel)
                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                    <i class="bi bi-x-circle me-1"></i> Cancel Order
                </button>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="wt-card p-4 h-100">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Order &amp; Customer Snapshot</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-muted">Claim Stub Number</dt>
                    <dd class="col-sm-7 fw-bold fs-5">{{ $order->claim_stub_number }}</dd>

                    <dt class="col-sm-5 text-muted">Customer Name</dt>
                    <dd class="col-sm-7">{{ $order->customer_name }}</dd>

                    <dt class="col-sm-5 text-muted">Contact Number</dt>
                    <dd class="col-sm-7">{{ $order->customer_contact }}</dd>

                    <dt class="col-sm-5 text-muted">Address</dt>
                    <dd class="col-sm-7">{{ $order->customer_address }}</dd>

                    <dt class="col-sm-5 text-muted">Laundry Category</dt>
                    <dd class="col-sm-7">{{ $order->category_name_snapshot }}</dd>

                    <dt class="col-sm-5 text-muted">Weight</dt>
                    <dd class="col-sm-7">{{ number_format((float) $order->weight_kg, 2) }} kg</dd>

                    <dt class="col-sm-5 text-muted">Price per kg</dt>
                    <dd class="col-sm-7">{{ $currency }}{{ number_format((float) $order->price_per_kg, 2) }}</dd>

                    @if($order->hasExpressPremium())
                        <dt class="col-sm-5 text-muted">Base Subtotal</dt>
                        <dd class="col-sm-7">{{ $currency }}{{ number_format($order->baseSubtotal(), 2) }}</dd>

                        <dt class="col-sm-5 text-muted">Express Premium ({{ $order->expressPremiumDescription() }})</dt>
                        <dd class="col-sm-7 text-danger fw-medium">+{{ $currency }}{{ number_format((float) $order->express_premium_amount, 2) }}</dd>
                    @endif

                    <dt class="col-sm-5 text-muted">Total Amount Due</dt>
                    <dd class="col-sm-7 fw-bold text-primary fs-5">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</dd>

                    <dt class="col-sm-5 text-muted">Estimated Pickup</dt>
                    <dd class="col-sm-7">{{ $order->estimated_pickup_date ? $order->estimated_pickup_date->format('M d, Y') : 'Not specified' }}</dd>

                    <dt class="col-sm-5 text-muted">Received By / Date</dt>
                    <dd class="col-sm-7">{{ $order->user?->name ?? 'System' }} &middot; {{ $order->created_at->format('M d, Y h:i A') }}</dd>

                    @if($order->isPaid())
                        <dt class="col-sm-5 text-muted">Payment Details</dt>
                        <dd class="col-sm-7 text-success fw-medium">
                            Paid via {{ $order->payment_method?->label() }} on {{ $order->payment_date?->format('M d, Y h:i A') }}
                        </dd>
                    @endif

                    @if($order->cancelled_at)
                        <dt class="col-sm-5 text-danger">Cancelled Info</dt>
                        <dd class="col-sm-7 text-danger">
                            <div>By {{ $order->cancelledBy?->name ?? 'Unknown' }} on {{ $order->cancelled_at->format('M d, Y h:i A') }}</div>
                            <div class="small">Reason: {{ $order->cancellation_reason }}</div>
                        </dd>
                    @endif
                </dl>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wt-card p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Queue Processing Stages</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Stage</th>
                                <th>Queue #</th>
                                <th>Status</th>
                                <th>Started</th>
                                <th>Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($order->queues as $queue)
                                <tr>
                                    <td class="fw-medium">{{ $queue->stage->label() }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $queue->formattedNumber() }}</span></td>
                                    <td><span class="badge {{ $queue->status->badgeClass() }}">{{ $queue->status->label() }}</span></td>
                                    <td class="small text-muted">{{ $queue->started_at?->format('M d, h:i A') ?? '—' }}</td>
                                    <td class="small text-muted">{{ $queue->completed_at?->format('M d, h:i A') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-muted text-center">No queue records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="wt-card p-4">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Order Status History</h2>
                <div class="list-group list-group-flush">
                    @forelse($order->orderStatusHistories as $history)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small">
                                        {{ \App\Models\OrderStatusHistory::formatStatus($history->old_status) }}
                                        &rarr;
                                        {{ \App\Models\OrderStatusHistory::formatStatus($history->new_status) }}
                                    </div>
                                    <div class="small text-muted">{{ $history->remarks }}</div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="small fw-medium">{{ $history->user?->name ?? 'System' }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $history->created_at?->format('M d, Y h:i A') }}</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">No status history recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Lost Claim Stub Verification Modal -->
    <div class="modal fade" id="lostStubModal" tabindex="-1" aria-labelledby="lostStubModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('orders.reprint-claim-stub', $order) }}" class="modal-content">
                @csrf
                <input type="hidden" name="mode" value="lost_original">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="lostStubModalLabel">Lost Claim Stub Verification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Verify the customer's identity before reprinting. The stub will keep reference <strong>{{ $order->claim_stub_number }}</strong> and display <strong>REPRINT — LOST ORIGINAL</strong>.
                    </div>
                    <div class="border rounded p-3 mb-3 bg-light small">
                        <div><strong>Customer:</strong> {{ $order->customer_name }}</div>
                        <div><strong>Contact Number:</strong> {{ $order->customer_contact }}</div>
                        <div><strong>Address:</strong> {{ $order->customer_address }}</div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="identity_verified" value="1" id="identityVerified" required>
                        <label class="form-check-label fw-medium" for="identityVerified">
                            I have verified the customer's identity and contact details against this order.
                        </label>
                    </div>
                    <div class="mb-0">
                        <label for="verification_note" class="form-label small fw-medium">Verification Note (optional)</label>
                        <input type="text" class="form-control form-control-sm" id="verification_note" name="verification_note" placeholder="e.g. Verified phone number and valid ID">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold">
                        <i class="bi bi-printer me-1"></i> Record &amp; Print Lost Stub Reprint
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($canCancel)
        <!-- Cancel Order Modal -->
        <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('orders.cancel', $order) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-danger" id="cancelOrderModalLabel">Cancel Order {{ $order->claim_stub_number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Cancelling preserves the order record and completed queue history, while marking active queue entries as Cancelled.
                        </p>
                        <div class="mb-0">
                            <label for="cancellation_reason" class="form-label fw-medium">Cancellation Reason <span class="text-danger">*</span></label>
                            <textarea
                                id="cancellation_reason"
                                name="cancellation_reason"
                                rows="3"
                                class="form-control"
                                placeholder="Explain why this order is being cancelled..."
                                required
                            ></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Keep Order</button>
                        <button type="submit" class="btn btn-danger btn-sm">Confirm Cancellation</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
