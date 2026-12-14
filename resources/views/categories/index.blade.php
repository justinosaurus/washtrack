@extends('layouts.app')

@section('title', 'Categories & Pricing')
@section('page-title', 'Categories & Express Pricing')

@section('content')
    @php($currency = config('washtrack.currency_symbol', '₱'))

    <div class="wt-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1">
                    <i class="bi bi-lightning-fill text-danger me-1"></i> Express Queue Price Premium
                </h2>
                <p class="text-muted small mb-0">
                    Configure the additional charge applied automatically when an order is created with <strong>Express</strong> priority. Existing orders keep their locked snapshot pricing.
                </p>
            </div>
            <span class="badge badge-priority-express">
                Current: {{ $expressPremium['type']->formatBadge($expressPremium['value'], $currency) }}
            </span>
        </div>

        <form method="POST" action="{{ route('settings.express-pricing.update') }}" class="row g-3 align-items-end">
            @csrf
            @method('PUT')

            <div class="col-md-4">
                <label for="express_premium_type" class="form-label small fw-medium">Premium Calculation Type <span class="text-danger">*</span></label>
                <select id="express_premium_type" name="express_premium_type" class="form-select @error('express_premium_type') is-invalid @enderror" required>
                    @foreach($premiumTypes as $premiumType)
                        <option
                            value="{{ $premiumType->value }}"
                            {{ old('express_premium_type', $expressPremium['type']->value) === $premiumType->value ? 'selected' : '' }}
                        >
                            {{ $premiumType->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label for="express_premium_value" class="form-label small fw-medium">
                    Premium Value (<span id="express-unit-label">{{ $expressPremium['type'] === \App\Enums\ExpressPremiumType::Percentage ? '%' : $currency }}</span>) <span class="text-danger">*</span>
                </label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="express_premium_value"
                    name="express_premium_value"
                    value="{{ old('express_premium_value', number_format($expressPremium['value'], 2, '.', '')) }}"
                    class="form-control @error('express_premium_value') is-invalid @enderror"
                    required
                >
            </div>

            <div class="col-md-3">
                <div class="small text-muted mb-1">Sample Preview (4.00 kg @ {{ $currency }}45.00/kg)</div>
                <div class="fw-semibold small border rounded px-3 py-2 bg-light" id="express-sample-preview">
                    Base {{ $currency }}180.00
                </div>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100">
                    <i class="bi bi-save me-1"></i> Save Rate
                </button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="wt-card p-4">
                <h2 class="h6 fw-bold mb-1">Add Laundry Category</h2>
                <p class="text-muted small mb-3">
                    Create a new category with its per-kilogram rate. Inactive categories are hidden from new order creation while historical orders retain their snapshot pricing.
                </p>

                <form method="POST" action="{{ route('categories.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="cat_name" class="form-label small fw-medium">Category Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="cat_name"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            placeholder="e.g. Heavy Blankets"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="cat_price" class="form-label small fw-medium">Price per kg ({{ $currency }}) <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            id="cat_price"
                            name="price_per_kg"
                            value="{{ old('price_per_kg') }}"
                            class="form-control @error('price_per_kg') is-invalid @enderror"
                            placeholder="e.g. 65.00"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="cat_desc" class="form-label small fw-medium">Description</label>
                        <textarea
                            id="cat_desc"
                            name="description"
                            rows="2"
                            class="form-control"
                            placeholder="Optional notes on handling or fabric types"
                        >{{ old('description') }}</textarea>
                    </div>

                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="cat_active" checked>
                        <label class="form-check-label small fw-medium" for="cat_active">Active immediately</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i> Add Category
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="wt-card">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Configured Laundry Categories</h2>
                    <span class="badge bg-secondary">{{ $categories->count() }} total</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Price / kg</th>
                                <th>Orders</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $category)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $category->name }}</div>
                                        @if($category->description)
                                            <small class="text-muted">{{ $category->description }}</small>
                                        @endif
                                    </td>
                                    <td class="fw-bold">{{ $currency }}{{ number_format((float) $category->price_per_kg, 2) }}</td>
                                    <td>{{ $category->orders_count }}</td>
                                    <td>
                                        @if($category->is_active)
                                            <span class="badge badge-status-completed">Active</span>
                                        @else
                                            <span class="badge badge-status-waiting">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button
                                                type="button"
                                                class="btn btn-outline-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editCategoryModal{{ $category->id }}"
                                            >
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>

                                            <form method="POST" action="{{ route('categories.toggle-status', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm {{ $category->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                    onclick="return confirm('{{ $category->is_active ? 'Deactivate' : 'Activate' }} category {{ addslashes($category->name) }}?')"
                                                >
                                                    {{ $category->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Category Modal -->
                                <div class="modal fade" id="editCategoryModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('categories.update', $category) }}" class="modal-content">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Category: {{ $category->name }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Category Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" value="{{ $category->name }}" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Price per kg ({{ $currency }}) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" min="0" name="price_per_kg" value="{{ number_format((float) $category->price_per_kg, 2, '.', '') }}" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Description</label>
                                                    <textarea name="description" rows="2" class="form-control">{{ $category->description }}</textarea>
                                                </div>
                                                <div class="form-check">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editCatActive{{ $category->id }}" {{ $category->is_active ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-medium" for="editCatActive{{ $category->id }}">Active</label>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No laundry categories found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('express_premium_type');
    const valueInput = document.getElementById('express_premium_value');
    const unitLabel = document.getElementById('express-unit-label');
    const samplePreview = document.getElementById('express-sample-preview');
    const currency = @json($currency);

    const updateSample = () => {
        if (!typeSelect || !valueInput || !unitLabel || !samplePreview) {
            return;
        }
        const type = typeSelect.value;
        const val = Math.max(0, parseFloat(valueInput.value) || 0);
        const sampleWeight = 4.0;
        const sampleBase = 180.0;
        let premium = 0;

        unitLabel.textContent = type === 'percentage' ? '%' : currency;

        if (type === 'percentage') {
            premium = sampleBase * (val / 100);
        } else if (type === 'fixed') {
            premium = val;
        } else if (type === 'per_kg') {
            premium = sampleWeight * val;
        }

        const total = sampleBase + premium;
        samplePreview.textContent = `${currency}${sampleBase.toFixed(2)} + ${currency}${premium.toFixed(2)} = ${currency}${total.toFixed(2)}`;
    };

    if (typeSelect && valueInput) {
        typeSelect.addEventListener('change', updateSample);
        valueInput.addEventListener('input', updateSample);
        updateSample();
    }
});
</script>
@endpush
