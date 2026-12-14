<?php

namespace App\Http\Controllers;

use App\Enums\QueueStage;
use App\Models\Queue;
use App\Services\QueueService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function index(Request $request, QueueService $queueService): View|JsonResponse
    {
        $board = $queueService->getBoardData();
        $stages = QueueStage::cases();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('queue.partials.board', compact('board', 'stages'))->render(),
            ]);
        }

        return view('queue.index', compact('board', 'stages'));
    }

    public function start(Request $request, Queue $queue, QueueService $queueService): RedirectResponse|JsonResponse
    {
        try {
            $updatedQueue = $queueService->startStage($queue, $request->user());
            $message = sprintf(
                '%s started for %s.',
                $updatedQueue->stage->label(),
                $updatedQueue->order->claim_stub_number
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('queue.index')
                ->withErrors(['queue' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            $board = $queueService->getBoardData();
            $stages = QueueStage::cases();

            return response()->json([
                'message' => $message,
                'html' => view('queue.partials.board', compact('board', 'stages'))->render(),
            ]);
        }

        return redirect()->route('queue.index')->with('success', $message);
    }

    public function finish(Request $request, Queue $queue, QueueService $queueService): RedirectResponse|JsonResponse
    {
        try {
            $completedQueue = $queueService->finishStage($queue, $request->user());
            $nextStage = $completedQueue->stage->next();
            $message = $nextStage !== null
                ? sprintf(
                    '%s finished for %s. Moved to %s queue.',
                    $completedQueue->stage->label(),
                    $completedQueue->order->claim_stub_number,
                    $nextStage->label()
                )
                : sprintf(
                    'Folding finished for %s. Order is now Ready for Pickup.',
                    $completedQueue->order->claim_stub_number
                );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('queue.index')
                ->withErrors(['queue' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            $board = $queueService->getBoardData();
            $stages = QueueStage::cases();

            return response()->json([
                'message' => $message,
                'html' => view('queue.partials.board', compact('board', 'stages'))->render(),
            ]);
        }

        return redirect()->route('queue.index')->with('success', $message);
    }
}
