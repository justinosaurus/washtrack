@extends('layouts.print')

@section('title', "Sticker {$order->claim_stub_number}")
@section('print-heading', "Laundry Sticker — {$order->claim_stub_number}")
@section('back-url', route('orders.show', $order))

@section('toolbar-actions')
    <a href="{{ route('orders.claim-stub', $order) }}" class="btn btn-outline-light btn-sm">
        <i class="bi bi-receipt me-1"></i> View Claim Stub
    </a>
@endsection

@push('styles')
<style>
    .sticker-sheet {
        max-width: 320px;
        margin: 0 auto;
        background: #ffffff;
        border: 2px solid #0f172a;
        border-radius: 0.4rem;
        padding: 1rem 1.15rem;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
    }

    .sticker-priority {
        border: 2px solid #0f172a;
        padding: 0.15rem 0.55rem;
        font-weight: 800;
        font-size: 0.85rem;
        text-transform: uppercase;
    }

    .sticker-priority.express {
        background-color: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    @media print {
        .sticker-sheet {
            border: 2px solid #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
@endpush

@section('content')
    <div class="sticker-sheet print-sheet">
        <div class="d-flex justify-content-between align-items-center border-bottom border-dark pb-2 mb-2">
            <span class="small fw-bold text-uppercase">{{ config('washtrack.shop_name') }}</span>
            <span class="sticker-priority {{ $order->priority === \App\Enums\OrderPriority::Express ? 'express' : '' }}">
                {{ $order->priority->label() }}
            </span>
        </div>

        <div class="text-center my-2">
            <div class="small text-muted text-uppercase" style="font-size: 0.7rem;">Claim Stub Ref #</div>
            <div class="fs-4 fw-bold font-monospace lh-sm">{{ $order->claim_stub_number }}</div>
        </div>

        <div class="border-top border-dark pt-2 small">
            <div class="mb-1">
                <span class="text-muted">Customer:</span>
                <div class="fw-bold fs-6 lh-sm">{{ $order->customer_name }}</div>
            </div>
            <div class="d-flex justify-content-between mt-2">
                <div>
                    <span class="text-muted d-block" style="font-size: 0.72rem;">Category</span>
                    <span class="fw-semibold">{{ $order->category_name_snapshot }}</span>
                </div>
                <div class="text-end">
                    <span class="text-muted d-block" style="font-size: 0.72rem;">Weight</span>
                    <span class="fw-bold">{{ number_format((float) $order->weight_kg, 2) }} kg</span>
                </div>
            </div>
        </div>
    </div>
@endsection
