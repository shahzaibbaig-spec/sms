<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $settings = $this->resolveSettings();
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current', 'status']);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Settings loaded successfully.',
                'data' => [
                    ...$settings,
                    'updated_by' => $request->user()?->only(['id', 'name']),
                ],
            ]);
        }

        return view('admin.settings.index', [
            'settings' => $settings,
            'academicYears' => $academicYears,
            'updatedBy' => $request->user()?->only(['id', 'name']),
        ]);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'string', 'max:80'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'grading_rules' => ['nullable', 'array'],
            'grading_rules.passing_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grading_rules.gpa_scale' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'grading_rules.remark' => ['nullable', 'string', 'max:255'],
        ]);

        $stored = Cache::get('admin.settings', []);
        if (! is_array($stored)) {
            $stored = [];
        }

        $payload = [
            'school_name' => $validated['school_name'],
            'timezone' => $validated['timezone'],
            'academic_year_id' => $validated['academic_year_id'] ?? null,
            'grading_rules' => $validated['grading_rules'] ?? [],
            'attendance_mode' => in_array(($stored['attendance_mode'] ?? 'morning'), ['morning', 'period_wise'], true)
                ? $stored['attendance_mode']
                : 'morning',
            'updated_by' => $request->user()?->only(['id', 'name']),
            'updated_at' => now()->toDateTimeString(),
        ];

        Cache::forever('admin.settings', $payload);

        return $request->expectsJson() || $request->wantsJson()
            ? response()->json([
                'message' => 'Settings updated successfully.',
                'data' => $payload,
            ])
            : back()->with('status', 'Settings updated successfully.');
    }

    private function resolveSettings(): array
    {
        $stored = Cache::get('admin.settings', []);

        return [
            'school_name' => $stored['school_name'] ?? config('app.name'),
            'timezone' => $stored['timezone'] ?? config('app.timezone'),
            'academic_year_id' => $stored['academic_year_id'] ?? AcademicYear::query()->where('is_current', true)->value('id'),
            'grading_rules' => is_array($stored['grading_rules'] ?? null) ? $stored['grading_rules'] : [],
            'attendance_mode' => in_array(($stored['attendance_mode'] ?? 'morning'), ['morning', 'period_wise'], true)
                ? $stored['attendance_mode']
                : 'morning',
            'updated_at' => $stored['updated_at'] ?? null,
        ];
    }
}
