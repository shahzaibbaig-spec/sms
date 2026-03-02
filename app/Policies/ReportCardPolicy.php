<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Support\TeacherAssignmentAccess;

class ReportCardPolicy
{
    /**
     * Per-request parent student map cache keyed by user ID.
     *
     * @var array<int, array<int, bool>>
     */
    private static array $parentStudentMapCache = [];

    public function before(User $user, string $ability): bool|null
    {
        if ((bool) ($user->is_super_user ?? false) || $user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        if ($user->hasRole('parent')) {
            return ! empty($this->resolveParentStudentMap($user));
        }

        return $user->can('reportcards.view');
    }

    public function view(User $user, ReportCard $reportCard): bool
    {
        if ($user->hasRole('parent')) {
            if ((string) $reportCard->status !== 'published') {
                return false;
            }

            return isset($this->resolveParentStudentMap($user)[(int) $reportCard->student_id]);
        }

        if ($user->hasRole('teacher')) {
            return $user->can('reportcards.view')
                && TeacherAssignmentAccess::canAccessStudentClass($user, (int) $reportCard->class_id);
        }

        if ($user->hasAnyRole(['principal', 'accounts'])) {
            return $user->can('reportcards.view');
        }

        return false;
    }

    public function generate(User $user, Student $student): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('reportcards.generate')) {
            return false;
        }

        $classId = (int) ($student->current_class_id ?: $student->class_id ?: 0);
        if ($classId <= 0) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessStudentClass($user, $classId);
    }

    public function review(User $user, ReportCard $reportCard): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('reportcards.review')) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessStudentClass($user, (int) $reportCard->class_id);
    }

    public function approve(User $user, ReportCard $reportCard): bool
    {
        return $user->hasRole('principal')
            && $user->can('reportcards.approve');
    }

    public function publish(User $user, ReportCard $reportCard): bool
    {
        return $user->hasRole('principal')
            && $user->can('reportcards.publish')
            && (string) $reportCard->status === 'approved';
    }

    /**
     * @return array<int, bool>
     */
    private function resolveParentStudentMap(User $user): array
    {
        $userId = (int) $user->getKey();
        if ($userId > 0 && isset(self::$parentStudentMapCache[$userId])) {
            return self::$parentStudentMapCache[$userId];
        }

        $studentMap = [];

        $user->loadMissing('portalProfile:id,user_id,student_id');
        $portalStudentId = (int) ($user->portalProfile?->student_id ?? 0);
        if ($portalStudentId > 0) {
            $studentMap[$portalStudentId] = true;
        }

        if (! empty($user->email)) {
            $guardianIds = Guardian::query()
                ->where('email', $user->email)
                ->pluck('id');

            if ($guardianIds->isNotEmpty()) {
                $linkedStudentIds = StudentGuardian::query()
                    ->whereIn('guardian_id', $guardianIds)
                    ->pluck('student_id');

                foreach ($linkedStudentIds as $studentId) {
                    $studentId = (int) $studentId;
                    if ($studentId > 0) {
                        $studentMap[$studentId] = true;
                    }
                }
            }
        }

        if ($userId > 0) {
            self::$parentStudentMapCache[$userId] = $studentMap;
        }

        return $studentMap;
    }
}

