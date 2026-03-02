<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MasterPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByModule = [
            'sis' => [
                'sis.students.view',
                'sis.students.create',
                'sis.students.update',
                'sis.students.delete',
                'sis.guardians.view',
                'sis.guardians.update',
                'sis.medical.view',
                'sis.medical.update',
                'sis.discipline.view',
                'sis.discipline.create',
                'sis.discipline.approve',
                'sis.documents.upload',
                'sis.documents.verify',
                'sis.enrollments.manage',
                'sis.notes.create',
                'sis.notes.view',
            ],
            'academics' => [
                'academics.classes.view',
                'academics.classes.manage',
                'academics.sections.view',
                'academics.sections.manage',
                'academics.subjects.view',
                'academics.subjects.manage',
                'academics.timetable.view',
                'academics.timetable.manage',
            ],
            'attendance' => [
                'attendance.view',
                'attendance.mark',
                'attendance.edit',
                'attendance.lock',
                'attendance.reports',
                'parent.attendance.view',
            ],
            'exams_marks' => [
                'exams.view',
                'exams.manage',
                'marks.view',
                'marks.enter',
                'marks.edit',
                'marks.lock',
                'results.publish',
            ],
            'fees_billing' => [
                'fees.view',
                'fees.invoice.create',
                'fees.invoice.update',
                'fees.payment.record',
                'fees.refund',
                'fees.reports',
            ],
            'payroll' => [
                'payroll.view',
                'payroll.run',
                'payroll.edit',
                'payroll.payslip.generate',
                'payroll.payslip.view',
            ],
            'teacher_information_system' => [
                'teacher.view',
                'teacher.manage',
                'teacher.assignments.manage',
                'teacher.schedule.view',
                'teacher.reports.create',
                'teacher.reports.view',
                'teacher.reports.approve',
            ],
            'report_cards' => [
                'reportcards.view',
                'reportcards.generate',
                'reportcards.review',
                'reportcards.approve',
                'reportcards.publish',
                'reportcards.template.manage',
            ],
            'reports_dashboards' => [
                'reports.view',
                'dashboards.view',
                'teacher.performance.view',
            ],
            'user_management' => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'roles.manage',
            ],
            'settings' => [
                'settings.view',
                'settings.update',
                'academic_year.manage',
                'grading_rules.manage',
            ],
        ];

        $allPermissions = array_values(array_unique(array_merge(...array_values($permissionsByModule))));

        foreach ($allPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $principalRole = Role::firstOrCreate([
            'name' => 'principal',
            'guard_name' => 'web',
        ]);

        $teacherRole = Role::firstOrCreate([
            'name' => 'teacher',
            'guard_name' => 'web',
        ]);

        $accountsRole = Role::firstOrCreate([
            'name' => 'accounts',
            'guard_name' => 'web',
        ]);

        $parentRole = Role::firstOrCreate([
            'name' => 'parent',
            'guard_name' => 'web',
        ]);

        $principalPermissions = [
            'sis.students.view',
            'sis.students.update',
            'sis.guardians.view',
            'sis.guardians.update',
            'sis.medical.view',
            'sis.discipline.view',
            'sis.discipline.create',
            'sis.discipline.approve',
            'sis.enrollments.manage',
            'sis.notes.view',
            'sis.notes.create',

            'academics.classes.view',
            'academics.classes.manage',
            'academics.sections.view',
            'academics.sections.manage',
            'academics.subjects.view',
            'academics.subjects.manage',
            'academics.timetable.view',
            'academics.timetable.manage',

            'attendance.view',
            'attendance.lock',
            'attendance.reports',

            'exams.view',
            'exams.manage',
            'marks.view',
            'marks.edit',
            'marks.lock',
            'results.publish',

            'teacher.view',
            'teacher.assignments.manage',
            'teacher.schedule.view',
            'teacher.reports.view',
            'teacher.reports.approve',

            'reportcards.view',
            'reportcards.review',
            'reportcards.approve',
            'reportcards.publish',

            'reports.view',
            'dashboards.view',
            'teacher.performance.view',

            'settings.view',
            'academic_year.manage',
            'grading_rules.manage',
        ];

        $teacherPermissions = [
            'sis.students.view',
            'sis.discipline.view',
            'sis.discipline.create',
            'sis.notes.view',
            'sis.notes.create',

            'academics.classes.view',
            'academics.sections.view',
            'academics.subjects.view',
            'academics.timetable.view',

            'attendance.view',
            'attendance.mark',
            'attendance.edit',

            'exams.view',
            'marks.view',
            'marks.enter',
            'marks.edit',

            'teacher.view',
            'teacher.schedule.view',
            'teacher.reports.create',
            'teacher.reports.view',

            'reportcards.view',
            'reportcards.generate',
            'reportcards.review',

            'dashboards.view',
        ];

        $accountsPermissions = [
            'sis.students.view',
            'sis.guardians.view',

            'teacher.view',

            'reportcards.view',

            'fees.view',
            'fees.invoice.create',
            'fees.invoice.update',
            'fees.payment.record',
            'fees.reports',

            'payroll.view',
            'payroll.run',
            'payroll.edit',
            'payroll.payslip.generate',
            'payroll.payslip.view',

            'reports.view',
            'dashboards.view',

            'attendance.view',
            'attendance.reports',
        ];

        $parentPermissions = [
            'parent.attendance.view',
        ];

        $this->giveMissingPermissionsToRole($adminRole, $allPermissions);
        $this->giveMissingPermissionsToRole($principalRole, $principalPermissions);
        $this->giveMissingPermissionsToRole($teacherRole, $teacherPermissions);
        $this->giveMissingPermissionsToRole($accountsRole, $accountsPermissions);
        $this->giveMissingPermissionsToRole($parentRole, $parentPermissions);
        $this->ensureFullAccessForAdminUsers($allPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Add only missing permissions; never remove existing ones.
     *
     * @param  array<int, string>  $permissionNames
     */
    private function giveMissingPermissionsToRole(Role $role, array $permissionNames): void
    {
        $uniqueNames = array_values(array_unique($permissionNames));

        /** @var Collection<int, Permission> $permissions */
        $permissions = Permission::query()
            ->whereIn('name', $uniqueNames)
            ->where('guard_name', $role->guard_name)
            ->get();

        $permissionsByName = $permissions->keyBy('name');

        foreach ($uniqueNames as $permissionName) {
            $permission = $permissionsByName->get($permissionName);
            if (! $permission instanceof Permission) {
                continue;
            }

            if (! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }
    }

    /**
     * Ensure all admin and super-admin accounts always have full access.
     *
     * @param  array<int, string>  $permissionNames
     */
    private function ensureFullAccessForAdminUsers(array $permissionNames): void
    {
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $fullAccessUsers = User::query()
            ->where('is_super_user', true)
            ->orWhereHas('roles', static function ($query): void {
                $query->where('name', 'admin');
            })
            ->with(['roles', 'permissions'])
            ->get();

        foreach ($fullAccessUsers as $user) {
            if ((bool) $user->is_super_user && ! $user->hasRole('admin')) {
                $user->assignRole($adminRole);
            }

            foreach ($permissionNames as $permissionName) {
                if (! $user->hasPermissionTo($permissionName)) {
                    $user->givePermissionTo($permissionName);
                }
            }
        }
    }
}
