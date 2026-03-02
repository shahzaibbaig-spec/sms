<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * Per-request cache of attendance sessions keyed by ID.
     *
     * @var array<int, AttendanceSession|null>
     */
    private static array $sessionCache = [];

    public function before(User $user, string $ability): bool|null
    {
        if ((bool) ($user->is_super_user ?? false) || $user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('teacher')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('parent')) {
            return $user->can('parent.attendance.view')
                && ! empty(AttendanceSessionPolicy::parentStudentMap($user));
        }

        return false;
    }

    public function view(User $user, AttendanceRecord $record): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('attendance.view');
        }

        $session = $this->resolveSession($record);
        if (! $session) {
            return false;
        }

        if ($user->hasRole('teacher')) {
            if (! $user->can('attendance.view')) {
                return false;
            }

            return AttendanceSessionPolicy::teacherCanAccessSession($user, $session);
        }

        if ($user->hasRole('parent')) {
            return AttendanceSessionPolicy::parentCanViewSession($user, $session, (int) $record->student_id);
        }

        return false;
    }

    public function create(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('attendance.mark')) {
            return false;
        }

        if (AttendanceSessionPolicy::isLockedSession($session)) {
            return false;
        }

        return AttendanceSessionPolicy::teacherCanAccessSession($user, $session);
    }

    public function mark(User $user, AttendanceSession $session): bool
    {
        return $this->create($user, $session);
    }

    public function update(User $user, AttendanceRecord $record): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('attendance.edit')) {
            return false;
        }

        $session = $this->resolveSession($record);
        if (! $session) {
            return false;
        }

        if (! AttendanceSessionPolicy::teacherCanAccessSession($user, $session)) {
            return false;
        }

        return AttendanceSessionPolicy::teacherCanEditSession($session);
    }

    public function edit(User $user, AttendanceRecord $record): bool
    {
        return $this->update($user, $record);
    }

    public function reports(User $user): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.reports');
    }

    public function approveCorrection(User $user, AttendanceRecord $record): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.lock');
    }

    public function approveCorrections(User $user): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.lock');
    }

    private function resolveSession(AttendanceRecord $record): ?AttendanceSession
    {
        if ($record->relationLoaded('attendanceSession')) {
            $loaded = $record->getRelation('attendanceSession');
            if ($loaded instanceof AttendanceSession) {
                self::$sessionCache[(int) $loaded->id] = $loaded;
            }

            return $loaded instanceof AttendanceSession ? $loaded : null;
        }

        $sessionId = (int) $record->attendance_session_id;
        if ($sessionId <= 0) {
            return null;
        }

        if (array_key_exists($sessionId, self::$sessionCache)) {
            return self::$sessionCache[$sessionId];
        }

        $session = AttendanceSession::query()
            ->select([
                'id',
                'period_id',
                'attendance_date',
                'class_id',
                'section_id',
                'subject_id',
                'teacher_id',
                'status',
                'locked_at',
                'academic_class_id',
                'date',
                'is_locked',
            ])
            ->find($sessionId);

        self::$sessionCache[$sessionId] = $session;

        return $session;
    }
}

