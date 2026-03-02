<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodController extends Controller
{
    /**
     * Optional admin period CRUD list.
     */
    public function index(Request $request): View|JsonResponse
    {
        $periods = Period::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->paginate(30)
            ->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($periods);
        }

        return view('admin.periods.index', [
            'periods' => $periods,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $period = Period::query()->create([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Period created successfully.',
                'data' => $period,
            ], 201);
        }

        return back()->with('status', 'Period created successfully.');
    }

    public function update(Request $request, Period $period): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $period->update([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Period updated successfully.',
                'data' => $period->fresh(),
            ]);
        }

        return back()->with('status', 'Period updated successfully.');
    }

    public function destroy(Request $request, Period $period): RedirectResponse|JsonResponse
    {
        $hasSessions = $period->attendanceSessions()->exists();
        if ($hasSessions) {
            $payload = ['message' => 'Cannot delete period with attendance sessions.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($payload, 422)
                : back()->withErrors($payload);
        }

        $period->delete();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Period deleted successfully.',
            ]);
        }

        return back()->with('status', 'Period deleted successfully.');
    }
}

