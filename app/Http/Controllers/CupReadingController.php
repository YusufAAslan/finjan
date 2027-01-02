<?php

namespace App\Http\Controllers;

use App\AI\CupReader;
use App\Enums\CupReadingStatus;
use App\Http\Requests\CupReadingRequest;
use App\Models\CupReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CupReadingController extends Controller
{
    public function show(Request $request, CupReader $reader): View
    {
        abort_unless(CupReader::enabled(), 404);

        $user = $request->user();
        // A retry can return a reading from before midnight, so the one just answered is shown first.
        $answered = CupReading::where('user_id', $user?->id)->find($request->session()->get('cup_reading_id'));

        return view('cup-reading', [
            'reading' => $user ? $answered ?? $reader->today($user) : null,
            'resting' => $reader->isResting(),
        ]);
    }

    /** The page reloads after a 200 and shows the reading, so the answer is rendered in one place only. */
    public function store(CupReadingRequest $request, CupReader $reader): JsonResponse
    {
        abort_unless(CupReader::enabled(), 404);

        $reading = $reader->read($request->user(), $request->validated('idempotency_key'), $request->validated('photo')->get());

        if ($reading->status === CupReadingStatus::Done) {
            $request->session()->flash('cup_reading_id', $reading->id);
        }

        [$status, $message] = match ($reading->status) {
            CupReadingStatus::Done => [200, null],
            CupReadingStatus::NotACup => [422, $reading->reading],
            CupReadingStatus::Pending => [409, __('cup.in_progress')],
            CupReadingStatus::Failed => [503, __('cup.unavailable')],
        };

        return response()->json(['message' => $message], $status);
    }
}
