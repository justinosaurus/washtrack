@extends('layouts.app')

@section('title', 'Order History')
@section('page-title', 'Order Status History & Audit Log')

@section('content')
    <div class="wt-card p-3 mb-4">
        <form method="GET" action="{{ route('history.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label small fw-medium mb-1">Search</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control form-control-sm"
                    placeholder="Claim stub #, customer, or remarks"
                >
            </div>
            <div class="col-6 col-md-3">
                <label for="status" class="form-label small fw-medium mb-1">New Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="user_id" class="form-label small fw-medium mb-1">User</label>
                <select id="user_id" name="user_id" class="form-select form-select-sm">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ (string) request('user_id') === (string) $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-center gap-3 pt-2">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="only_cancellations" value="1" id="only_cancellations" {{ request()->boolean('only_cancellations') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-medium" for="only_cancellations">Cancellations only</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('history.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="wt-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Claim Stub</th>
                        <th>Customer</th>
                        <th>Transition</th>
                        <th>Remarks</th>
                        <th>Performed By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $entry)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $entry->created_at?->format('M d, Y h:i A') }}</td>
                            <td>
                                @if($entry->order)
                                    <a href="{{ route('orders.show', $entry->order) }}" class="fw-bold text-decoration-none">
                                        {{ $entry->order->claim_stub_number }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $entry->order?->customer_name ?? '—' }}</td>
                            <td class="small">
                                <span class="badge bg-light text-dark border">{{ \App\Models\OrderStatusHistory::formatStatus($entry->old_status) }}</span>
                                <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                <span class="badge bg-primary">{{ \App\Models\OrderStatusHistory::formatStatus($entry->new_status) }}</span>
                            </td>
                            <td class="small">{{ $entry->remarks }}</td>
                            <td class="small fw-medium">{{ $entry->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No order history records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($histories->hasPages())
            <div class="p-3 border-top">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
@endsection
