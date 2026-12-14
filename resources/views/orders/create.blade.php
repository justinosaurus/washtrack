@extends('layouts.app')

@section('title', 'Create Order')
@section('page-title', 'Create Laundry Order')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="wt-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">New Laundry Order</h2>
                        <p class="text-muted small mb-0">Enter customer details, select an active laundry category, and weigh the laundry.</p>
                    </div>
                </div>

                @if($categories->isEmpty())
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        No active laundry categories are available. Please ask an Administrator to activate or add categories first.
                    </div>
                @else
                    <form method="POST" action="{{ route('orders.store') }}" id="create-order-form">
                        @csrf

                        <h3 class="h6 text-uppercase text-muted fw-bold mb-3">Customer Information</h3>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label fw-medium">Customer Name <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="customer_name"
                                    name="customer_name"
                                    value="{{ old('customer_name') }}"
                                    class="form-control @error('customer_name') is-invalid @enderror"
                                    placeholder="e.g. Juan Dela Cruz"
                                    required
                                >
                                @error('customer_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="customer_contact" class="form-label fw-medium">Contact Number <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="customer_contact"
                                    name="customer_contact"
                                    value="{{ old('customer_contact') }}"
                                    class="form-control @error('customer_contact') is-invalid @enderror"
                                    placeholder="e.g. 09171234567"
                                    required
                                >
                                @error('customer_contact')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="customer_address" class="form-label fw-medium">Address <span class="text-danger">*</span></label>
                                <textarea
                                    id="customer_address"
                                    name="customer_address"
                                    rows="2"
                                    class="form-control @error('customer_address') is-invalid @enderror"
                                    placeholder="House/Unit No., Street, Barangay"
                                    required
                                >{{ old('customer_address') }}</textarea>
                                @error('customer_address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <h3 class="h6 text-uppercase text-muted fw-bold mb-3">Laundry Details</h3>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="category_id" class="form-label fw-medium">Laundry Category <span class="text-danger">*</span></label>
                                <select
                                    id="category_id"
                                    name="category_id"
                                    class="form-select @error('category_id') is-invalid @enderror"
                                    required
                                >
                                    <option value="">-- Select Category --</option>
                                    @foreach($categories as $category)
                                        <option
                                            value="{{ $category->id }}"
                                            data-price="{{ number_format((float) $category->price_per_kg, 2, '.', '') }}"
                                            {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}
                                        >
                                            {{ $category->name }} ({{ $currency }}{{ number_format((float) $category->price_per_kg, 2) }}/kg)
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="weight_kg" class="form-label fw-medium">Weight (kg) <span class="text-danger">*</span></label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    max="500"
                                    id="weight_kg"
                                    name="weight_kg"
                                    value="{{ old('weight_kg') }}"
                                    class="form-control @error('weight_kg') is-invalid @enderror"
                                    placeholder="e.g. 5.50"
                                    required
                                >
                                @error('weight_kg')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-medium">Priority <span class="text-danger">*</span></label>
                                <div class="d-flex gap-3 pt-1">
                                    @foreach($priorities as $priority)
                                        <div class="form-check">
                                            <input
                                                class="form-check-input"
                                                type="radio"
                                                name="priority"
                                                id="priority_{{ $priority->value }}"
                                                value="{{ $priority->value }}"
                                                {{ old('priority', 'normal') === $priority->value ? 'checked' : '' }}
                                                required
                                            >
                                            <label class="form-check-label fw-medium" for="priority_{{ $priority->value }}">
                                                <span class="badge {{ $priority->badgeClass() }}">{{ $priority->label() }}</span>
                                                @if($priority === \App\Enums\OrderPriority::Express)
                                                    <small class="text-danger ms-1">({{ $expressPremium['type']->formatBadge($expressPremium['value'], $currency) }})</small>
                                                @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('priority')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="estimated_pickup_date" class="form-label fw-medium">Estimated Pickup Date</label>
                                <input
                                    type="date"
                                    id="estimated_pickup_date"
                                    name="estimated_pickup_date"
                                    value="{{ old('estimated_pickup_date', now()->addDay()->toDateString()) }}"
                                    min="{{ now()->toDateString() }}"
                                    class="form-control @error('estimated_pickup_date') is-invalid @enderror"
                                >
                                @error('estimated_pickup_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-circle me-1"></i> Register Order &amp; Generate Claim Stub
                            </button>
                            <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="wt-card p-4">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Order Summary Preview</h2>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Price per kg:</span>
                    <span class="fw-semibold" id="preview-price">{{ $currency }}0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Weight:</span>
                    <span class="fw-semibold" id="preview-weight">0.00 kg</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Base Subtotal:</span>
                    <span class="fw-semibold" id="preview-base">{{ $currency }}0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2" id="preview-express-row">
                    <span class="text-muted">
                        Express Premium
                        <small class="text-danger">({{ $expressPremium['type']->formatBadge($expressPremium['value'], $currency) }})</small>:
                    </span>
                    <span class="fw-semibold text-danger" id="preview-express">{{ $currency }}0.00</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold">Estimated Total Due:</span>
                    <span class="fs-4 fw-bold text-primary" id="preview-total">{{ $currency }}0.00</span>
                </div>
                <div class="alert alert-light border small mb-0">
                    <ul class="mb-0 ps-3">
                        <li>Final total is computed and locked on the server.</li>
                        <li>Initial payment status is <strong>UNPAID</strong> (payable upon pickup).</li>
                        <li>Order is automatically added to the <strong>Washing</strong> queue.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const categorySelect = document.getElementById('category_id');
    const weightInput = document.getElementById('weight_kg');
    const priorityInputs = document.querySelectorAll('input[name="priority"]');
    const previewPrice = document.getElementById('preview-price');
    const previewWeight = document.getElementById('preview-weight');
    const previewBase = document.getElementById('preview-base');
    const previewExpress = document.getElementById('preview-express');
    const previewExpressRow = document.getElementById('preview-express-row');
    const previewTotal = document.getElementById('preview-total');
    const currency = @json($currency);
    const expressType = @json($expressPremium['type']->value);
    const expressValue = @json((float) $expressPremium['value']);

    const updatePreview = () => {
        if (!categorySelect || !weightInput) {
            return;
        }
        const selected = categorySelect.options[categorySelect.selectedIndex];
        const price = selected && selected.dataset.price ? parseFloat(selected.dataset.price) : 0;
        const rawWeight = parseFloat(weightInput.value) || 0;
        const weight = rawWeight > 0 ? rawWeight : 0;
        const baseSubtotal = price * weight;

        const checkedPriority = document.querySelector('input[name="priority"]:checked');
        const isExpress = checkedPriority && checkedPriority.value === 'express';

        let expressAmount = 0;
        if (isExpress && expressValue > 0 && weight > 0) {
            if (expressType === 'percentage') {
                expressAmount = baseSubtotal * (expressValue / 100);
            } else if (expressType === 'fixed') {
                expressAmount = expressValue;
            } else if (expressType === 'per_kg') {
                expressAmount = weight * expressValue;
            }
        } else if (isExpress && expressType === 'fixed' && expressValue > 0) {
            expressAmount = expressValue;
        }

        const total = baseSubtotal + expressAmount;

        previewPrice.textContent = `${currency}${price.toFixed(2)}`;
        previewWeight.textContent = `${weight.toFixed(2)} kg`;
        if (previewBase) {
            previewBase.textContent = `${currency}${baseSubtotal.toFixed(2)}`;
        }
        if (previewExpress && previewExpressRow) {
            previewExpress.textContent = `+${currency}${expressAmount.toFixed(2)}`;
            previewExpressRow.classList.toggle('d-none', !isExpress);
        }
        previewTotal.textContent = `${currency}${total.toFixed(2)}`;
    };

    if (categorySelect && weightInput) {
        categorySelect.addEventListener('change', updatePreview);
        weightInput.addEventListener('input', updatePreview);
        priorityInputs.forEach((radio) => radio.addEventListener('change', updatePreview));
        updatePreview();
    }
});
</script>
@endpush
