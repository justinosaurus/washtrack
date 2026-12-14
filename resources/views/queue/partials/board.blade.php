<div class="row g-3">
    @foreach($stages as $stage)
        @php
            $normalEntries = $board[$stage->value][\App\Enums\OrderPriority::Normal->value] ?? collect();
            $expressEntries = $board[$stage->value][\App\Enums\OrderPriority::Express->value] ?? collect();
            $totalInStage = $normalEntries->count() + $expressEntries->count();
            $stageIcon = match ($stage) {
                \App\Enums\QueueStage::Washing => 'bi-water text-info',
                \App\Enums\QueueStage::Drying => 'bi-wind text-primary',
                \App\Enums\QueueStage::Folding => 'bi-layers text-secondary',
            };
        @endphp

        <div class="col-12 col-lg-4">
            <div class="wt-queue-column h-100">
                <div class="wt-queue-column-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi {{ $stageIcon }} fs-5"></i>
                        <h2 class="h6 fw-bold mb-0">{{ $stage->label() }}</h2>
                    </div>
                    <span class="badge bg-dark">{{ $totalInStage }} active</span>
                </div>

                <!-- Normal Queue Section -->
                <div class="wt-queue-section">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-uppercase text-secondary">
                            Normal Queue
                        </span>
                        <span class="badge bg-light text-dark border">{{ $normalEntries->count() }}</span>
                    </div>

                    @forelse($normalEntries as $entry)
                        @include('queue.partials.entry-card', ['entry' => $entry])
                    @empty
                        <div class="text-muted small py-2 text-center border rounded bg-light">
                            No Normal entries in {{ $stage->label() }}.
                        </div>
                    @endforelse
                </div>

                <!-- Express Queue Section -->
                <div class="wt-queue-section">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-uppercase text-danger">
                            <i class="bi bi-lightning-fill me-1"></i>Express Queue
                        </span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">{{ $expressEntries->count() }}</span>
                    </div>

                    @forelse($expressEntries as $entry)
                        @include('queue.partials.entry-card', ['entry' => $entry])
                    @empty
                        <div class="text-muted small py-2 text-center border rounded bg-light">
                            No Express entries in {{ $stage->label() }}.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
