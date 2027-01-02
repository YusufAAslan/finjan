<?php

namespace App\Http\Controllers;

use App\AI\CupReader;
use App\Enums\CupReadingStatus;
use App\Http\Requests\CupReadingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CupReadingController extends Controller
{
    public function show(Request $request, CupReader $reader): View
    {
        abort_unless(CupReader::enabled(), 404);

        $reading = $request->user() ? $reader->latest($request->user()) : null;

        return view('cup-reading', [
            'reading' => $reading,
            'isTodays' => (bool) $reading?->updated_at->isToday(),
            'resting' => $reader->isResting(),
        ]);
    }

    /** The page reloads after a 200 and shows the reading, so the answer is rendered in one place only. */
    public function store(CupReadingRequest $request, CupReader $reader): JsonResponse
    {
        abort_unless(CupReader::enabled(), 404);

        $reading = $reader->read($request->user(), $request->validated('idempotency_key'), $request->validated('photo')->get());

        [$status, $message] = match ($reading->status) {
            CupReadingStatus::Done => [200, null],
            CupReadingStatus::NotACup => [422, $reading->reading],
            CupReadingStatus::Pending => [409, __('cup.in_progress')],
            CupReadingStatus::Failed => [503, __('cup.unavailable')],
        };

        return response()->json(['message' => $message], $status);
    }
}
