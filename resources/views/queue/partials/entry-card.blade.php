@php
    $isProcessing = $entry->isProcessing();
    $isExpress = $entry->priority === \App\Enums\OrderPriority::Express;
    $durationText = $isProcessing
        ? 'Processing ' . ($entry->started_at?->diffForHumans(parts: 2, short: true) ?? 'just now')
        : 'Waiting ' . ($entry->created_at?->diffForHumans(parts: 2, short: true) ?? 'just now');
@endphp

<div class="wt-queue-entry mb-2 {{ $isProcessing ? 'is-processing' : 'is-waiting' }} {{ $isExpress ? 'is-express' : '' }}">
    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
        <div class="d-flex flex-wrap align-items-center gap-1">
            <span class="badge bg-dark">{{ $entry->formattedNumber() }}</span>
            <a href="{{ route('orders.show', $entry->order) }}" class="fw-bold text-decoration-none small">
                {{ $entry->order->claim_stub_number }}
            </a>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <span class="badge {{ $entry->priority->badgeClass() }}">{{ $entry->priority->label() }}</span>
            <span class="badge {{ $entry->status->badgeClass() }}">{{ $entry->status->label() }}</span>
        </div>
    </div>

    <div class="fw-semibold small text-truncate">{{ $entry->order->customer_name }}</div>
    <div class="text-muted small mb-2">
        {{ $entry->order->category_name_snapshot }} &middot; {{ number_format((float) $entry->order->weight_kg, 2) }} kg
    </div>

    <div class="d-flex align-items-center justify-content-between gap-2 pt-1 border-top">
        <small class="text-muted">
            <i class="bi bi-clock me-1"></i>{{ $durationText }}
        </small>

        @if($entry->isWaiting())
            <form method="POST" action="{{ route('queue.start', $entry) }}" data-queue-action="start">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-play-fill me-1"></i>Start Processing
                </button>
            </form>
        @elseif($entry->isProcessing())
            <form method="POST" action="{{ route('queue.finish', $entry) }}" data-queue-action="finish">
                @csrf
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-check2 me-1"></i>Finish Stage
                </button>
            </form>
        @endif
    </div>
</div>
