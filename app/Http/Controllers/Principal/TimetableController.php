<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassTeacher;
use App\Models\Period;
use App\Models\Section;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimetableSlot;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TimetableController extends Controller
{
    private const DAY_NAMES = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $selectedDate = $this->resolveSelectedDate($request);
        $dayOfWeek = (int) $selectedDate->dayOfWeekIso;

        $filters = [
            'date' => $selectedDate->toDateString(),
            'day_of_week' => $dayOfWeek,
            'academic_class_id' => $request->integer('academic_class_id') ?: null,
            'section_id' => $request->integer('section_id') ?: null,
            'subject_id' => $request->integer('subject_id') ?: null,
            'teacher_id' => $request->integer('teacher_id') ?: null,
            'range' => in_array((string) $request->input('range'), ['daily', 'weekly'], true)
                ? (string) $request->input('range')
                : 'daily',
            'view_mode' => in_array((string) $request->input('view_mode'), ['classwise', 'teacherwise', 'subjectwise'], true)
                ? (string) $request->input('view_mode')
                : 'classwise',
        ];

        $slotsTableReady = Schema::hasTable('timetable_slots');
        $entries = new LengthAwarePaginator([], 0, 25, 1, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
        $groupedEntries = collect();
        $weeklyGroupedEntries = collect();

        if ($slotsTableReady) {
            $baseQuery = TimetableSlot::query()
                ->with([
                    'teacher.user:id,name',
                    'academicClass:id,name',
                    'section:id,academic_class_id,name',
                    'subject:id,name,code',
                    'period:id,name,start_time,end_time,sort_order',
                ])
                ->where('day_of_week', $filters['day_of_week'])
                ->leftJoin('periods', 'periods.id', '=', 'timetable_slots.period_id')
                ->select('timetable_slots.*');

            if ($filters['academic_class_id']) {
                $baseQuery->where('timetable_slots.academic_class_id', $filters['academic_class_id']);
            }

            if ($filters['section_id']) {
                $baseQuery->where('timetable_slots.section_id', $filters['section_id']);
            }

            if ($filters['subject_id']) {
                $baseQuery->where('timetable_slots.subject_id', $filters['subject_id']);
            }

            if ($filters['teacher_id']) {
                $baseQuery->where('timetable_slots.teacher_id', $filters['teacher_id']);
            }

            $entries = (clone $baseQuery)
                ->where('timetable_slots.day_of_week', $filters['day_of_week'])
                ->orderBy('periods.sort_order')
                ->orderBy('periods.start_time')
                ->orderBy('timetable_slots.academic_class_id')
                ->orderBy('timetable_slots.section_id')
                ->paginate(30)
                ->withQueryString();

            if ($filters['range'] === 'weekly') {
                $weeklyRows = (clone $baseQuery)
                    ->whereBetween('timetable_slots.day_of_week', [1, 7])
                    ->orderBy('timetable_slots.day_of_week')
                    ->orderBy('periods.sort_order')
                    ->orderBy('periods.start_time')
                    ->orderBy('timetable_slots.academic_class_id')
                    ->orderBy('timetable_slots.section_id')
                    ->get();

                $weeklyGroupedEntries = $this->buildWeeklyGroupedEntries($weeklyRows, $filters['view_mode']);
            } else {
                $groupedEntries = $this->buildGroupedEntries(collect($entries->items()), $filters['view_mode']);
            }
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => $slotsTableReady
                    ? 'Daily timetable fetched successfully.'
                    : 'Timetable slots table is not available. Run migrations first.',
                'filters' => $filters,
                'day_name' => $this->dayName($dayOfWeek),
                'grouped' => $groupedEntries,
                'weekly_grouped' => $weeklyGroupedEntries,
                'data' => $entries,
            ]);
        }

        return view('principal.timetable.index', [
            'slotsTableReady' => $slotsTableReady,
            'entries' => $entries,
            'groupedEntries' => $groupedEntries,
            'weeklyGroupedEntries' => $weeklyGroupedEntries,
            'filters' => $filters,
            'selectedDate' => $selectedDate,
            'dayName' => $this->dayName($dayOfWeek),
            'dayOptions' => self::DAY_NAMES,
            'classes' => AcademicClass::query()->orderBy('level_order')->orderBy('name')->get(['id', 'name']),
            'sections' => Section::query()->with('academicClass:id,name')->orderBy('name')->get(['id', 'academic_class_id', 'name']),
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name', 'code']),
            'teachers' => Teacher::query()->with('user:id,name')->where('is_active', true)->orderBy('name')->get(['id', 'user_id', 'name']),
            'periods' => Period::query()->orderBy('sort_order')->orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if (! Schema::hasTable('timetable_slots')) {
            return back()->withErrors(['timetable' => 'Timetable slots table is not available. Run migrations first.']);
        }

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'period_id' => ['required', 'exists:periods,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'slot_type' => ['required', 'in:class_teacher,subject'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! Section::query()
            ->whereKey($validated['section_id'])
            ->where('academic_class_id', $validated['academic_class_id'])
            ->exists()
        ) {
            return back()->withErrors(['section_id' => 'Selected section does not belong to selected class.']);
        }

        if ($validated['slot_type'] === 'subject' && empty($validated['subject_id'])) {
            return back()->withErrors(['subject_id' => 'Subject is required for subject timetable slots.']);
        }

        if ($validated['slot_type'] === 'class_teacher') {
            $validated['subject_id'] = null;
        }

        $duplicateClassSlot = TimetableSlot::query()
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period_id', $validated['period_id'])
            ->where('academic_class_id', $validated['academic_class_id'])
            ->where('section_id', $validated['section_id'])
            ->exists();

        if ($duplicateClassSlot) {
            return back()->withErrors(['period_id' => 'A timetable slot already exists for this class/section at the selected day and period.']);
        }

        $duplicateTeacherSlot = TimetableSlot::query()
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period_id', $validated['period_id'])
            ->where('teacher_id', $validated['teacher_id'])
            ->exists();

        if ($duplicateTeacherSlot) {
            return back()->withErrors(['teacher_id' => 'This teacher is already assigned at the selected day and period.']);
        }

        $entry = DB::transaction(function () use ($validated): TimetableSlot {
            $slot = TimetableSlot::query()->create($validated);

            if ($slot->slot_type === 'subject' && $slot->subject_id) {
                TeacherAssignment::query()->firstOrCreate([
                    'teacher_id' => $slot->teacher_id,
                    'academic_class_id' => $slot->academic_class_id,
                    'section_id' => $slot->section_id,
                    'subject_id' => $slot->subject_id,
                ]);
            }

            if ($slot->slot_type === 'class_teacher') {
                ClassTeacher::query()->updateOrCreate(
                    [
                        'academic_class_id' => $slot->academic_class_id,
                        'section_id' => $slot->section_id,
                    ],
                    [
                        'teacher_id' => $slot->teacher_id,
                    ]
                );

                SchoolClass::query()
                    ->where('academic_class_id', $slot->academic_class_id)
                    ->where('section_id', $slot->section_id)
                    ->update(['class_teacher_id' => $slot->teacher_id]);
            }

            return $slot;
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Timetable slot saved successfully.',
                'data' => $entry->load(['teacher.user', 'academicClass', 'section', 'subject', 'period']),
            ], 201);
        }

        return back()->with('status', 'Timetable slot saved successfully.');
    }

    public function update(Request $request, TimetableSlot $entry): RedirectResponse|JsonResponse
    {
        if (! Schema::hasTable('timetable_slots')) {
            return back()->withErrors(['timetable' => 'Timetable slots table is not available. Run migrations first.']);
        }

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'period_id' => ['required', 'exists:periods,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'slot_type' => ['required', 'in:class_teacher,subject'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! Section::query()
            ->whereKey($validated['section_id'])
            ->where('academic_class_id', $validated['academic_class_id'])
            ->exists()
        ) {
            return back()->withErrors(['section_id' => 'Selected section does not belong to selected class.']);
        }

        if ($validated['slot_type'] === 'subject' && empty($validated['subject_id'])) {
            return back()->withErrors(['subject_id' => 'Subject is required for subject timetable slots.']);
        }

        if ($validated['slot_type'] === 'class_teacher') {
            $validated['subject_id'] = null;
        }

        $duplicateClassSlot = TimetableSlot::query()
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period_id', $validated['period_id'])
            ->where('academic_class_id', $validated['academic_class_id'])
            ->where('section_id', $validated['section_id'])
            ->whereKeyNot($entry->id)
            ->exists();

        if ($duplicateClassSlot) {
            return back()->withErrors(['period_id' => 'A timetable slot already exists for this class/section at the selected day and period.']);
        }

        $duplicateTeacherSlot = TimetableSlot::query()
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period_id', $validated['period_id'])
            ->where('teacher_id', $validated['teacher_id'])
            ->whereKeyNot($entry->id)
            ->exists();

        if ($duplicateTeacherSlot) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'This teacher is already assigned at the selected day and period.',
                ], 422);
            }

            return back()->withErrors([
                'teacher_id' => 'This teacher is already assigned at the selected day and period.',
            ]);
        }

        DB::transaction(function () use ($entry, $validated): void {
            $entry->update($validated);

            if ($entry->slot_type === 'subject' && $entry->subject_id) {
                TeacherAssignment::query()->firstOrCreate([
                    'teacher_id' => $entry->teacher_id,
                    'academic_class_id' => $entry->academic_class_id,
                    'section_id' => $entry->section_id,
                    'subject_id' => $entry->subject_id,
                ]);
            }

            if ($entry->slot_type === 'class_teacher') {
                ClassTeacher::query()->updateOrCreate(
                    [
                        'academic_class_id' => $entry->academic_class_id,
                        'section_id' => $entry->section_id,
                    ],
                    [
                        'teacher_id' => $entry->teacher_id,
                    ]
                );

                SchoolClass::query()
                    ->where('academic_class_id', $entry->academic_class_id)
                    ->where('section_id', $entry->section_id)
                    ->update(['class_teacher_id' => $entry->teacher_id]);
            }
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Timetable slot updated successfully.',
                'data' => $entry->fresh()->load(['teacher.user', 'academicClass', 'section', 'subject', 'period']),
            ]);
        }

        return back()->with('status', 'Timetable slot updated successfully.');
    }

    public function destroy(Request $request, TimetableSlot $entry): RedirectResponse|JsonResponse
    {
        $entry->delete();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Timetable slot deleted successfully.',
            ]);
        }

        return back()->with('status', 'Timetable slot deleted successfully.');
    }

    private function resolveSelectedDate(Request $request): Carbon
    {
        $date = (string) $request->input('date', '');
        if ($date === '') {
            return now()->startOfDay();
        }

        try {
            return Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }

    private function dayName(int $dayOfWeek): string
    {
        return self::DAY_NAMES[$dayOfWeek] ?? 'Unknown';
    }

    /**
     * @return Collection<string, Collection<int, TimetableSlot>>
     */
    private function buildGroupedEntries(Collection $entries, string $viewMode): Collection
    {
        return $entries
            ->groupBy(function (TimetableSlot $entry) use ($viewMode): string {
                return match ($viewMode) {
                    'teacherwise' => (string) ($entry->teacher?->user?->name ?? $entry->teacher?->name ?? 'Unassigned Teacher'),
                    'subjectwise' => (string) ($entry->subject?->name ?? 'No Subject'),
                    default => trim((string) ($entry->academicClass?->name ?? 'Unknown Class').' - '.(string) ($entry->section?->name ?? 'N/A')),
                };
            })
            ->sortKeys();
    }

    /**
     * @return Collection<int, array{day_of_week:int,day_name:string,groups:Collection<string, Collection<int, TimetableSlot>>}>
     */
    private function buildWeeklyGroupedEntries(Collection $entries, string $viewMode): Collection
    {
        return $entries
            ->groupBy(static fn (TimetableSlot $entry): int => (int) $entry->day_of_week)
            ->sortKeys()
            ->map(fn (Collection $dayEntries, int $day): array => [
                'day_of_week' => $day,
                'day_name' => $this->dayName($day),
                'groups' => $this->buildGroupedEntries($dayEntries, $viewMode),
            ]);
    }
}
