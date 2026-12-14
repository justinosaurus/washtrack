<?php

namespace App\Services;

use App\Models\Order;

class ClaimStubGenerator
{
    /**
     * Generate the next unique claim stub number (e.g., LND-2026-00001).
     * Must be called inside a database transaction.
     */
    public function generateNextNumber(): string
    {
        $prefix = (string) config('washtrack.claim_stub_prefix', 'LND');
        $year = now()->format('Y');
        $likePattern = "{$prefix}-{$year}-%";

        $latestStub = Order::query()
            ->where('claim_stub_number', 'like', $likePattern)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('claim_stub_number');

        $nextSequence = 1;

        if ($latestStub !== null) {
            $parts = explode('-', $latestStub);
            $lastPart = end($parts);
            if (is_string($lastPart) && ctype_digit($lastPart)) {
                $nextSequence = ((int) $lastPart) + 1;
            }
        }

        return sprintf('%s-%s-%05d', $prefix, $year, $nextSequence);
    }
}
