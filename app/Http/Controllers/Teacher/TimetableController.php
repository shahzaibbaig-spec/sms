<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TimetableSlot;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    /**
     * Teacher daily timetable:
     * - Class teachers: class-wise + own timetable.
     * - Subject teachers: own timetable only.
     */
    public function index(Request $request): View|JsonResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $selectedDate = $this->resolveSelectedDate($request);
        $dayOfWeek = (int) $selectedDate->dayOfWeekIso;

        if (! Schema::hasTable('timetable_slots')) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Timetable slots table is not available. Run migrations first.',
                    'filters' => [
                        'date' => $selectedDate->toDateString(),
                        'day_of_week' => $dayOfWeek,
                    ],
                    'classwise' => [],
                    'own' => [],
                ]);
            }

            return view('teacher.timetable.index', [
                'slotsTableReady' => false,
                'selectedDate' => $selectedDate,
                'dayName' => $this->dayName($dayOfWeek),
                'isClassTeacher' => false,
                'classwiseSlots' => collect(),
                'ownSlots' => collect(),
            ]);
        }

        $teacher->loadMissing([
            'classTeacherAssignments:id,teacher_id,academic_class_id,section_id',
            'managedClasses:id,class_teacher_id,academic_class_id,section_id',
        ]);

        /** @var array<string, array{academic_class_id:int,section_id:int}> $classTeacherPairs */
        $classTeacherPairs = [];

        foreach ($teacher->classTeacherAssignments as $assignment) {
            $key = $this->pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($key !== null) {
                $classTeacherPairs[$key] = [
                    'academic_class_id' => (int) $assignment->academic_class_id,
                    'section_id' => (int) $assignment->section_id,
                ];
            }
        }

        foreach ($teacher->managedClasses as $class) {
            $key = $this->pairKey($class->academic_class_id, $class->section_id);
            if ($key !== null) {
                $classTeacherPairs[$key] = [
                    'academic_class_id' => (int) $class->academic_class_id,
                    'section_id' => (int) $class->section_id,
                ];
            }
        }

        $isClassTeacher = ! empty($classTeacherPairs);

        $ownSlots = TimetableSlot::query()
            ->with([
                'period:id,name,start_time,end_time,sort_order',
                'academicClass:id,name',
                'section:id,name,academic_class_id',
                'subject:id,name,code',
                'teacher.user:id,name',
            ])
            ->where('day_of_week', $dayOfWeek)
            ->where('teacher_id', $teacher->id)
            ->leftJoin('periods', 'periods.id', '=', 'timetable_slots.period_id')
            ->select('timetable_slots.*')
            ->orderBy('periods.sort_order')
            ->orderBy('periods.start_time')
            ->orderBy('timetable_slots.academic_class_id')
            ->orderBy('timetable_slots.section_id')
            ->get();

        $classwiseSlots = collect();
        if ($isClassTeacher) {
            $classwiseSlots = TimetableSlot::query()
                ->with([
                    'period:id,name,start_time,end_time,sort_order',
                    'academicClass:id,name',
                    'section:id,name,academic_class_id',
                    'subject:id,name,code',
                    'teacher.user:id,name',
                ])
                ->where('day_of_week', $dayOfWeek)
                ->where(function ($query) use ($classTeacherPairs): void {
                    foreach ($classTeacherPairs as $pair) {
                        $query->orWhere(function ($pairQuery) use ($pair): void {
                            $pairQuery->where('academic_class_id', $pair['academic_class_id'])
                                ->where('section_id', $pair['section_id']);
                        });
                    }
                })
                ->leftJoin('periods', 'periods.id', '=', 'timetable_slots.period_id')
                ->select('timetable_slots.*')
                ->orderBy('periods.sort_order')
                ->orderBy('periods.start_time')
                ->orderBy('timetable_slots.academic_class_id')
                ->orderBy('timetable_slots.section_id')
                ->get()
                ->groupBy(static fn (TimetableSlot $slot): string => trim((string) ($slot->academicClass?->name ?? 'Class').' - '.(string) ($slot->section?->name ?? 'Section')))
                ->sortKeys();
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Teacher timetable fetched successfully.',
                'filters' => [
                    'date' => $selectedDate->toDateString(),
                    'day_of_week' => $dayOfWeek,
                    'day_name' => $this->dayName($dayOfWeek),
                ],
                'is_class_teacher' => $isClassTeacher,
                'classwise' => $classwiseSlots,
                'own' => $ownSlots,
            ]);
        }

        return view('teacher.timetable.index', [
            'slotsTableReady' => true,
            'selectedDate' => $selectedDate,
            'dayName' => $this->dayName($dayOfWeek),
            'isClassTeacher' => $isClassTeacher,
            'classwiseSlots' => $classwiseSlots,
            'ownSlots' => $ownSlots,
        ]);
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

    private function pairKey(mixed $academicClassId, mixed $sectionId): ?string
    {
        $academicClassId = (int) $academicClassId;
        $sectionId = (int) $sectionId;

        if ($academicClassId <= 0 || $sectionId <= 0) {
            return null;
        }

        return $academicClassId.':'.$sectionId;
    }
}
