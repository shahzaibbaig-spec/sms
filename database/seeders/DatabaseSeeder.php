<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassTeacher;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Mark;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentPortalProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'students.view',
            'students.create',
            'students.edit',
            'students.delete',
            'teachers.view',
            'teachers.create',
            'teachers.edit',
            'teachers.delete',
            'classes.manage',
            'sections.manage',
            'subjects.manage',
            'assignments.manage',
            'attendance.mark',
            'attendance.view',
            'marks.enter',
            'marks.edit',
            'marks.override',
            'performance.view',
            'fees.view',
            'fees.manage',
            'payroll.manage',
            'payslips.export',
            'portal.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $adminRole = Role::findOrCreate(UserRole::Admin->value, 'web');
        $principalRole = Role::findOrCreate(UserRole::Principal->value, 'web');
        $teacherRole = Role::findOrCreate(UserRole::Teacher->value, 'web');
        $accountsRole = Role::findOrCreate(UserRole::Accounts->value, 'web');
        $parentRole = Role::findOrCreate(UserRole::Parent->value, 'web');

        $adminRole->syncPermissions(Permission::all());
        $principalRole->syncPermissions([
            'students.view',
            'teachers.view',
            'classes.manage',
            'sections.manage',
            'subjects.manage',
            'assignments.manage',
            'attendance.view',
            'marks.edit',
            'marks.override',
            'performance.view',
        ]);
        $teacherRole->syncPermissions([
            'students.view',
            'attendance.mark',
            'marks.enter',
            'marks.edit',
        ]);
        $accountsRole->syncPermissions([
            'students.view',
            'teachers.view',
            'fees.view',
            'fees.manage',
            'payroll.manage',
            'payslips.export',
        ]);
        $parentRole->syncPermissions(['portal.view']);

        DB::transaction(function () use ($teacherRole, $adminRole, $principalRole, $accountsRole, $parentRole): void {
            $admin = User::updateOrCreate(
                ['email' => 'admin@sms.test'],
                [
                    'name' => 'Super Admin',
                    'role' => UserRole::Admin->value,
                    'is_super_user' => true,
                    'password' => Hash::make('password'),
                ]
            );
            $admin->syncRoles($adminRole);

            $principal = User::updateOrCreate(
                ['email' => 'principal@sms.test'],
                [
                    'name' => 'School Principal',
                    'role' => UserRole::Principal->value,
                    'is_super_user' => false,
                    'password' => Hash::make('password'),
                ]
            );
            $principal->syncRoles($principalRole);

            $accounts = User::updateOrCreate(
                ['email' => 'accounts@sms.test'],
                [
                    'name' => 'Accounts Officer',
                    'role' => UserRole::Accounts->value,
                    'is_super_user' => false,
                    'password' => Hash::make('password'),
                ]
            );
            $accounts->syncRoles($accountsRole);

            $teacherUser = User::updateOrCreate(
                ['email' => 'teacher@sms.test'],
                [
                    'name' => 'Class Teacher',
                    'role' => UserRole::Teacher->value,
                    'is_super_user' => false,
                    'password' => Hash::make('password'),
                ]
            );
            $teacherUser->syncRoles($teacherRole);

            $salaryProfile = SalaryProfile::updateOrCreate(
                ['name' => 'Default Teacher Salary'],
                [
                    'basic' => 50000,
                    'allowances_json' => ['medical' => 1500, 'transport' => 1000],
                    'deductions_json' => ['tax' => 1000],
                ]
            );

            $teacher = Teacher::updateOrCreate(
                ['user_id' => $teacherUser->id],
                [
                    'employee_id' => 'T-1001',
                    'name' => $teacherUser->name,
                    'designation' => 'Class Teacher',
                    'phone' => '03001234567',
                    'base_salary' => 50000,
                    'salary_profile_id' => $salaryProfile->id,
                    'joined_on' => now()->subYears(2)->toDateString(),
                    'joining_date' => now()->subYears(2)->toDateString(),
                    'is_active' => true,
                ]
            );

            $academicClass = AcademicClass::updateOrCreate(
                ['name' => 'Grade 1'],
                ['level_order' => 1]
            );

            $section = Section::updateOrCreate(
                [
                    'academic_class_id' => $academicClass->id,
                    'name' => 'A',
                ]
            );

            $class = SchoolClass::updateOrCreate(
                ['name' => 'Grade 1', 'section' => 'A'],
                [
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'class_teacher_id' => $teacher->id,
                ]
            );

            $subject = Subject::updateOrCreate(
                ['school_class_id' => $class->id, 'name' => 'Mathematics'],
                ['teacher_id' => $teacher->id, 'code' => 'MTH-1A']
            );

            TeacherAssignment::updateOrCreate(
                [
                    'teacher_id' => $teacher->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'subject_id' => $subject->id,
                ]
            );

            ClassTeacher::updateOrCreate(
                [
                    'teacher_id' => $teacher->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                ]
            );

            FeeStructure::updateOrCreate(
                ['academic_class_id' => $academicClass->id],
                ['monthly_fee' => 8500, 'misc_fee_default' => 0]
            );

            $student = Student::updateOrCreate(
                ['admission_number' => 'ADM-1001'],
                [
                    'name' => 'Ali Khan',
                    'father_name' => 'Mr. Khan',
                    'phone' => '03111222333',
                    'first_name' => 'Ali',
                    'last_name' => 'Khan',
                    'guardian_name' => 'Mr. Khan',
                    'guardian_phone' => '03111222333',
                    'current_class_id' => $class->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'monthly_fee' => 8500,
                    'fee_due_day' => 10,
                    'status' => 'active',
                    'is_active' => true,
                ]
            );

            $portalUser = User::updateOrCreate(
                ['email' => 'parent@sms.test'],
                [
                    'name' => 'Ali Khan Parent',
                    'role' => UserRole::Parent->value,
                    'is_super_user' => false,
                    'password' => Hash::make('password'),
                ]
            );
            $portalUser->syncRoles($parentRole);

            StudentPortalProfile::updateOrCreate(
                ['user_id' => $portalUser->id],
                [
                    'student_id' => $student->id,
                    'relation_type' => 'parent',
                    'relationship_notes' => 'Guardian portal access',
                ]
            );

            $attendanceDate = now()->subDay()->toDateString();
            $studentAttendance = StudentAttendance::query()
                ->where('school_class_id', $class->id)
                ->where('student_id', $student->id)
                ->whereDate('date', $attendanceDate)
                ->first();

            if ($studentAttendance) {
                $studentAttendance->update([
                    'teacher_id' => $teacher->id,
                    'status' => 'present',
                ]);
            } else {
                StudentAttendance::create([
                    'school_class_id' => $class->id,
                    'student_id' => $student->id,
                    'date' => $attendanceDate,
                    'teacher_id' => $teacher->id,
                    'status' => 'present',
                ]);
            }

            $attendanceSession = AttendanceSession::query()
                ->where('academic_class_id', $academicClass->id)
                ->where('section_id', $section->id)
                ->whereDate('date', $attendanceDate)
                ->first();

            if ($attendanceSession) {
                $attendanceSession->update([
                    'taken_by_teacher_id' => $teacher->id,
                    'is_locked' => false,
                ]);
            } else {
                $attendanceSession = AttendanceSession::create([
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'date' => $attendanceDate,
                    'taken_by_teacher_id' => $teacher->id,
                    'is_locked' => false,
                ]);
            }

            AttendanceRecord::updateOrCreate(
                [
                    'attendance_session_id' => $attendanceSession->id,
                    'student_id' => $student->id,
                ],
                [
                    'status' => 'present',
                    'remarks' => 'Seeded attendance',
                ]
            );

            $exam = Exam::updateOrCreate(
                [
                    'name' => 'Mid Term',
                    'term' => 'Term 1',
                    'year' => (int) now()->format('Y'),
                ],
                [
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'end_date' => now()->startOfMonth()->addDays(5)->toDateString(),
                    'is_locked' => false,
                ]
            );

            ExamSubject::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'academic_class_id' => $academicClass->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'total_marks' => 100,
                    'passing_marks' => 40,
                ]
            );

            Mark::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'teacher_id' => $teacher->id,
                    'exam_id' => $exam->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'school_class_id' => $class->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'term' => 'Term 1',
                    'exam_name' => 'Mid Term',
                    'marks_obtained' => 84,
                    'obtained_marks' => 84,
                    'total_marks' => 100,
                    'remarks' => 'Good progress',
                    'is_locked' => false,
                ]
            );

            $overdueInvoiceDate = now()->subMonth()->startOfMonth();
            $overdueInvoice = FeeInvoice::query()
                ->where('student_id', $student->id)
                ->whereDate('invoice_month', $overdueInvoiceDate->toDateString())
                ->first();

            if ($overdueInvoice) {
                $overdueInvoice->update([
                    'month' => (int) $overdueInvoiceDate->format('m'),
                    'year' => (int) $overdueInvoiceDate->format('Y'),
                    'due_date' => now()->subDays(10)->toDateString(),
                    'amount' => 8500,
                    'amount_paid' => 0,
                    'status' => 'overdue',
                    'payment_status' => 'overdue',
                    'paid_at' => null,
                    'notes' => 'Auto generated for demo',
                ]);
            } else {
                FeeInvoice::create([
                    'student_id' => $student->id,
                    'invoice_month' => $overdueInvoiceDate->toDateString(),
                    'month' => (int) $overdueInvoiceDate->format('m'),
                    'year' => (int) $overdueInvoiceDate->format('Y'),
                    'due_date' => now()->subDays(10)->toDateString(),
                    'amount' => 8500,
                    'amount_paid' => 0,
                    'status' => 'overdue',
                    'payment_status' => 'overdue',
                    'paid_at' => null,
                    'notes' => 'Auto generated for demo',
                ]);
            }

            $currentInvoiceDate = now()->startOfMonth();
            $currentInvoice = FeeInvoice::query()
                ->where('student_id', $student->id)
                ->whereDate('invoice_month', $currentInvoiceDate->toDateString())
                ->first();

            if ($currentInvoice) {
                $currentInvoice->update([
                    'month' => (int) $currentInvoiceDate->format('m'),
                    'year' => (int) $currentInvoiceDate->format('Y'),
                    'due_date' => now()->addDays(5)->toDateString(),
                    'amount' => 8500,
                    'amount_paid' => 0,
                    'status' => 'unpaid',
                    'payment_status' => 'unpaid',
                    'paid_at' => null,
                    'notes' => 'Current month invoice',
                ]);
            } else {
                $currentInvoice = FeeInvoice::create([
                    'student_id' => $student->id,
                    'invoice_month' => $currentInvoiceDate->toDateString(),
                    'month' => (int) $currentInvoiceDate->format('m'),
                    'year' => (int) $currentInvoiceDate->format('Y'),
                    'due_date' => now()->addDays(5)->toDateString(),
                    'amount' => 8500,
                    'amount_paid' => 0,
                    'status' => 'unpaid',
                    'payment_status' => 'unpaid',
                    'paid_at' => null,
                    'notes' => 'Current month invoice',
                ]);
            }

            FeePayment::updateOrCreate(
                [
                    'fee_invoice_id' => $currentInvoice->id,
                    'ref_no' => 'SEED-PAY-1001',
                ],
                [
                    'paid_amount' => 3000,
                    'paid_on' => now()->toDateString(),
                    'method' => 'cash',
                    'notes' => 'Partial fee payment',
                ]
            );

            $partialPaid = (float) $currentInvoice->payments()->sum('paid_amount');
            $currentInvoice->update([
                'amount_paid' => $partialPaid,
                'payment_status' => $partialPaid >= (float) $currentInvoice->amount ? 'paid' : 'partial',
                'status' => $partialPaid >= (float) $currentInvoice->amount ? 'paid' : 'unpaid',
                'paid_at' => $partialPaid >= (float) $currentInvoice->amount ? now() : null,
            ]);

            $allowances = 2500;
            $deductions = 1000;
            $basic = 50000;
            $net = $basic + $allowances - $deductions;
            $payrollMonth = now()->startOfMonth();

            $payrollRun = PayrollRun::updateOrCreate(
                [
                    'month' => (int) $payrollMonth->format('m'),
                    'year' => (int) $payrollMonth->format('Y'),
                ],
                [
                    'processed_by' => $accounts->id,
                    'status' => 'processed',
                    'notes' => 'Seeded payroll run',
                ]
            );

            $payrollItem = PayrollItem::updateOrCreate(
                [
                    'payroll_run_id' => $payrollRun->id,
                    'teacher_id' => $teacher->id,
                ],
                [
                    'salary_profile_id' => $salaryProfile->id,
                    'gross' => $basic + $allowances,
                    'deductions' => $deductions,
                    'net' => $net,
                    'status' => 'generated',
                ]
            );

            Payslip::updateOrCreate(
                ['payroll_item_id' => $payrollItem->id],
                [
                    'pdf_path' => sprintf(
                        'payslips/%04d-%02d/%s.pdf',
                        (int) $payrollMonth->format('Y'),
                        (int) $payrollMonth->format('m'),
                        strtolower($teacher->employee_id)
                    ),
                    'generated_at' => now(),
                ]
            );

            $payroll = Payroll::query()
                ->where('teacher_id', $teacher->id)
                ->whereDate('payroll_month', $payrollMonth->toDateString())
                ->first();

            if ($payroll) {
                $payroll->update([
                    'basic_salary' => $basic,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net_salary' => $net,
                    'status' => 'generated',
                    'paid_at' => null,
                    'notes' => 'Seeded payroll record',
                ]);
            } else {
                Payroll::create([
                    'teacher_id' => $teacher->id,
                    'payroll_month' => $payrollMonth->toDateString(),
                    'basic_salary' => $basic,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net_salary' => $net,
                    'status' => 'generated',
                    'paid_at' => null,
                    'notes' => 'Seeded payroll record',
                ]);
            }

            User::factory(5)->create([
                'role' => UserRole::Teacher->value,
                'is_super_user' => false,
            ])->each(function (User $user) use ($teacherRole): void {
                $user->syncRoles($teacherRole);
            });

            $admin->touch();
        });

        $this->call([
            SisRolePermissionSeeder::class,
            SisDemoSeeder::class,
            SISPermissionSeeder::class,
            MasterPermissionSeeder::class,
        ]);
    }
}
