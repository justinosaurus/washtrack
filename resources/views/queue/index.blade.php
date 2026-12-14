@extends('layouts.app')

@section('title', 'Queue Management')
@section('page-title', 'Queue Management')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <p class="text-muted small mb-0">
                Unified live view of <strong>Washing</strong>, <strong>Drying</strong>, and <strong>Folding</strong> queues. Entries are listed in FIFO order within Normal and Express queues.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <span class="text-muted small" id="queue-last-sync">Live view</span>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="queue-auto-refresh" checked>
                <label class="form-check-label small" for="queue-auto-refresh">Auto-refresh (15s)</label>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm" id="refresh-queue-btn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>
    </div>

    <div id="queue-ajax-alert" class="d-none" role="alert"></div>

    <div id="queue-board-container" data-refresh-url="{{ route('queue.index') }}">
        @include('queue.partials.board', ['board' => $board, 'stages' => $stages])
    </div>
@endsection
