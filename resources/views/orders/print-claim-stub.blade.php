@extends('layouts.print')

@section('title', "Claim Stub {$order->claim_stub_number}")
@section('print-heading', "Claim Stub — {$order->claim_stub_number}")
@section('back-url', route('orders.show', $order))

@section('toolbar-actions')
    <a href="{{ route('orders.sticker', $order) }}" class="btn btn-outline-light btn-sm">
        <i class="bi bi-tag me-1"></i> View Sticker
    </a>
@endsection

@push('styles')
<style>
    .claim-stub-sheet {
        max-width: 440px;
        margin: 0 auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        padding: 1.5rem;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .claim-stub-divider {
        border-top: 1px dashed #64748b;
        margin: 0.85rem 0;
    }

    .reprint-banner {
        border: 2px solid #dc2626;
        color: #dc2626;
        font-weight: 800;
        text-align: center;
        padding: 0.4rem 0.75rem;
        letter-spacing: 0.05em;
        margin-bottom: 0.9rem;
        font-size: 0.95rem;
    }

    .reprint-standard-banner {
        border: 2px solid #0f172a;
        color: #0f172a;
        font-weight: 700;
        text-align: center;
        padding: 0.35rem 0.75rem;
        letter-spacing: 0.05em;
        margin-bottom: 0.9rem;
        font-size: 0.9rem;
    }
</style>
@endpush

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="claim-stub-sheet print-sheet">
        @if($mode === 'lost_original')
            <div class="reprint-banner">
                REPRINT — LOST ORIGINAL
            </div>
        @elseif($mode === 'standard')
            <div class="reprint-standard-banner">
                REPRINT
            </div>
        @endif

        <div class="text-center mb-3">
            <h1 class="h5 fw-bold mb-0">{{ config('washtrack.shop_name') }}</h1>
            <div class="small text-muted">{{ config('washtrack.shop_address') }}</div>
            <div class="small text-muted">Tel: {{ config('washtrack.shop_contact') }}</div>
            <div class="fw-bold text-uppercase mt-2 small tracking-wide">Laundry Claim Stub</div>
        </div>

        <div class="text-center border rounded p-2 mb-3 bg-light">
            <div class="small text-muted text-uppercase">Claim Stub Reference</div>
            <div class="fs-4 fw-bold font-monospace">{{ $order->claim_stub_number }}</div>
        </div>

        <table class="table table-sm table-borderless mb-0 small">
            <tbody>
                <tr>
                    <th class="text-muted ps-0" style="width: 44%;">Customer Name:</th>
                    <td class="fw-semibold text-end pe-0">{{ $order->customer_name }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Contact Number:</th>
                    <td class="text-end pe-0">{{ $order->customer_contact }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Laundry Category:</th>
                    <td class="fw-medium text-end pe-0">{{ $order->category_name_snapshot }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Weight:</th>
                    <td class="text-end pe-0">{{ number_format((float) $order->weight_kg, 2) }} kg</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Price per kg:</th>
                    <td class="text-end pe-0">{{ $currency }}{{ number_format((float) $order->price_per_kg, 2) }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Priority:</th>
                    <td class="text-end pe-0 fw-bold text-uppercase">{{ $order->priority->label() }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Date Received:</th>
                    <td class="text-end pe-0">{{ $order->created_at->format('M d, Y h:i A') }}</td>
                </tr>
                <tr>
                    <th class="text-muted ps-0">Est. Pickup Date:</th>
                    <td class="text-end pe-0">{{ $order->estimated_pickup_date ? $order->estimated_pickup_date->format('M d, Y') : 'To be advised' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="claim-stub-divider"></div>

        @if($order->hasExpressPremium())
            <div class="d-flex justify-content-between align-items-center small mb-1">
                <span class="text-muted">Base Laundry Subtotal:</span>
                <span>{{ $currency }}{{ number_format($order->baseSubtotal(), 2) }}</span>
            </div>
            <div class="d-flex justify-content-between align-items-center small mb-2">
                <span class="text-muted">Express Premium ({{ $order->expressPremiumDescription() }}):</span>
                <span class="fw-semibold">+{{ $currency }}{{ number_format((float) $order->express_premium_amount, 2) }}</span>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold">TOTAL AMOUNT DUE:</span>
            <span class="fs-5 fw-bold">{{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</span>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="small fw-semibold">PAYMENT STATUS:</span>
            @if($order->isPaid())
                <span class="badge bg-success fs-6">PAID ({{ $order->payment_method?->label() }})</span>
            @else
                <span class="badge bg-dark fs-6">UNPAID</span>
            @endif
        </div>

        <div class="claim-stub-divider"></div>

        <div class="small">
            <div class="fw-bold mb-1">Claiming Instructions:</div>
            <ul class="ps-3 mb-2 text-muted" style="font-size: 0.78rem;">
                @foreach(config('washtrack.claim_instructions', []) as $instruction)
                    <li>{{ $instruction }}</li>
                @endforeach
            </ul>
            <div class="text-center text-muted pt-1" style="font-size: 0.72rem;">
                Processed by: {{ $order->user?->name ?? 'Staff' }} &middot; Printed {{ now()->format('M d, Y h:i A') }}
            </div>
        </div>
    </div>
@endsection
