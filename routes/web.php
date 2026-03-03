<?php

use App\Http\Controllers\Accounts\FeeController;
use App\Http\Controllers\Accounts\PayrollController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\PeriodController as AdminPeriodController;
use App\Http\Controllers\Admin\ReportCardTemplateController as AdminReportCardTemplateController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\TeacherManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\ParentAttendanceController as PortalParentAttendanceController;
use App\Http\Controllers\Portal\ParentReportCardController as PortalParentReportCardController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Principal\AttendanceController as PrincipalAttendanceController;
use App\Http\Controllers\Principal\ClassController as PrincipalClassController;
use App\Http\Controllers\Principal\ExamController as PrincipalExamController;
use App\Http\Controllers\Principal\MarkController as PrincipalMarkController;
use App\Http\Controllers\Principal\MarkLockController as PrincipalMarkLockController;
use App\Http\Controllers\Principal\TeacherPerformanceController;
use App\Http\Controllers\Principal\TimetableController as PrincipalTimetableController;
use App\Http\Controllers\LessonPlannerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportCardWorkflowController;
use App\Http\Controllers\Sis\ActivityController as SisActivityController;
use App\Http\Controllers\Sis\AchievementController as SisAchievementController;
use App\Http\Controllers\Sis\DisciplineController as SisDisciplineController;
use App\Http\Controllers\Sis\DocumentController as SisDocumentController;
use App\Http\Controllers\Sis\EnrollmentController as SisEnrollmentController;
use App\Http\Controllers\Sis\GuardianController as SisGuardianController;
use App\Http\Controllers\Sis\MedicalProfileController as SisMedicalProfileController;
use App\Http\Controllers\Sis\NoteController as SisNoteController;
use App\Http\Controllers\Sis\StudentController as SisStudentController;
use App\Http\Controllers\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Teacher\MarkController as TeacherMarkController;
use App\Http\Controllers\Teacher\ReportCardController as TeacherReportCardController;
use App\Http\Controllers\Teacher\TimetableController as TeacherTimetableController;
use App\Http\Controllers\TeacherReportController;
use App\Http\Controllers\TeacherScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/global-search/students', [SisStudentController::class, 'search'])
        ->middleware('permission:sis.students.view')
        ->name('sis.global-search.students');

    Route::get('/report-cards/{reportCard}/pdf', [ReportCardWorkflowController::class, 'download'])
        ->name('reportcards.download');

    // Shared SIS profile pages (UI-segregated to academic staff; permission middleware remains primary gate).
    Route::prefix('sis')->name('sis.')->middleware('role:admin|principal|teacher')->group(function () {
        Route::get('/students/{student}', [SisStudentController::class, 'show'])
            ->middleware('permission:sis.students.view')
            ->name('students.show');
        Route::get('/students/{student}/profile-pdf', [SisStudentController::class, 'profilePdf'])
            ->middleware('permission:sis.students.view')
            ->name('students.profile-pdf');

        Route::get('/documents/{document}/download', [SisDocumentController::class, 'download'])
            ->middleware(['permission:sis.students.view', 'signed'])
            ->name('documents.download');

        Route::get('/students/{student}/tabs/overview', [SisStudentController::class, 'tabOverview'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.overview');
        Route::get('/students/{student}/tabs/guardians', [SisStudentController::class, 'tabGuardians'])
            ->middleware('permission:sis.guardians.view')
            ->name('students.tabs.guardians');
        Route::get('/students/{student}/tabs/enrollment', [SisStudentController::class, 'tabEnrollment'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.enrollment');
        Route::get('/students/{student}/tabs/attendance', [SisStudentController::class, 'tabAttendance'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.attendance');
        Route::get('/students/{student}/tabs/marks', [SisStudentController::class, 'tabMarks'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.marks');
        Route::get('/students/{student}/tabs/fees', [SisStudentController::class, 'tabFees'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.fees');
        Route::get('/students/{student}/tabs/medical', [SisStudentController::class, 'tabMedical'])
            ->middleware('permission:sis.medical.view')
            ->name('students.tabs.medical');
        Route::get('/students/{student}/tabs/discipline', [SisStudentController::class, 'tabDiscipline'])
            ->middleware('permission:sis.discipline.view')
            ->name('students.tabs.discipline');
        Route::get('/students/{student}/tabs/achievements', [SisStudentController::class, 'tabAchievements'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.achievements');
        Route::get('/students/{student}/tabs/documents', [SisStudentController::class, 'tabDocuments'])
            ->middleware('permission:sis.students.view')
            ->name('students.tabs.documents');
        Route::get('/students/{student}/tabs/notes', [SisStudentController::class, 'tabNotes'])
            ->middleware('permission:sis.notes.view')
            ->name('students.tabs.notes');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        // User management (users.* + roles.manage)
        Route::get('/users', [UserManagementController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');
        Route::patch('/users/{user}/roles', [UserManagementController::class, 'update'])
            ->middleware('permission:roles.manage')
            ->name('users.roles.update');
        Route::get('/users/permissions/matrix', [UserManagementController::class, 'permissionsMatrix'])
            ->middleware('permission:roles.manage')
            ->name('users.permissions.matrix');
        Route::post('/users/permissions/matrix', [UserManagementController::class, 'updatePermissionsMatrix'])
            ->middleware('permission:roles.manage')
            ->name('users.permissions.matrix.update');

        // Existing admin screens retained, now permission-gated.
        Route::get('/students', [StudentManagementController::class, 'index'])
            ->middleware('permission:sis.students.view')
            ->name('students.index');
        Route::post('/students', [StudentManagementController::class, 'store'])
            ->middleware('permission:sis.students.create')
            ->name('students.store');
        Route::patch('/students/{student}', [StudentManagementController::class, 'update'])
            ->middleware('permission:sis.students.update')
            ->name('students.update');
        Route::delete('/students/{student}', [StudentManagementController::class, 'destroy'])
            ->middleware('permission:sis.students.delete')
            ->name('students.destroy');

        Route::get('/teachers', [TeacherScheduleController::class, 'adminIndex'])
            ->middleware('permission:teacher.view')
            ->name('teachers.index');
        Route::get('/teachers/manage', [TeacherManagementController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('teachers.manage');
        Route::get('/teachers/{teacher}', [TeacherScheduleController::class, 'adminShow'])
            ->middleware('permission:teacher.schedule.view')
            ->name('teachers.show');
        Route::post('/teachers/{teacher}/assign', [TeacherScheduleController::class, 'assign'])
            ->middleware('permission:teacher.assignments.manage')
            ->name('teachers.assign');
        Route::post('/teachers', [TeacherManagementController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('teachers.store');
        Route::patch('/teachers/{teacher}', [TeacherManagementController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherManagementController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('teachers.destroy');

        // Settings
        Route::get('/settings', [AdminSettingsController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('settings.index');
        Route::patch('/settings', [AdminSettingsController::class, 'update'])
            ->middleware('permission:settings.update')
            ->name('settings.update');

        // Report card templates
        Route::get('/report-card-templates', [AdminReportCardTemplateController::class, 'index'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.index');
        Route::get('/report-card-templates/create', [AdminReportCardTemplateController::class, 'create'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.create');
        Route::post('/report-card-templates', [AdminReportCardTemplateController::class, 'store'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.store');
        Route::get('/report-card-templates/{reportCardTemplate}/edit', [AdminReportCardTemplateController::class, 'edit'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.edit');
        Route::match(['put', 'patch'], '/report-card-templates/{reportCardTemplate}', [AdminReportCardTemplateController::class, 'update'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.update');
        Route::delete('/report-card-templates/{reportCardTemplate}', [AdminReportCardTemplateController::class, 'destroy'])
            ->middleware('permission:reportcards.template.manage')
            ->name('report-card-templates.destroy');

        // Optional admin attendance management (period CRUD + full viewer)
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])
            ->middleware('permission:attendance.view')
            ->name('attendance.index');

        // Report card workflow (admin override)
        Route::post('/report-cards/{reportCard}/review', [ReportCardWorkflowController::class, 'review'])
            ->middleware('permission:reportcards.review')
            ->name('reportcards.review');
        Route::post('/report-cards/{reportCard}/approve', [ReportCardWorkflowController::class, 'approve'])
            ->middleware('permission:reportcards.approve')
            ->name('reportcards.approve');
        Route::post('/report-cards/{reportCard}/publish', [ReportCardWorkflowController::class, 'publish'])
            ->middleware('permission:reportcards.publish')
            ->name('reportcards.publish');

        Route::get('/periods', [AdminPeriodController::class, 'index'])
            ->middleware('permission:attendance.view')
            ->name('periods.index');
        Route::post('/periods', [AdminPeriodController::class, 'store'])
            ->middleware('permission:attendance.lock')
            ->name('periods.store');
        Route::patch('/periods/{period}', [AdminPeriodController::class, 'update'])
            ->middleware('permission:attendance.lock')
            ->name('periods.update');
        Route::delete('/periods/{period}', [AdminPeriodController::class, 'destroy'])
            ->middleware('permission:attendance.lock')
            ->name('periods.destroy');

        // SIS admin routes
        Route::prefix('sis')->name('sis.')->group(function () {
            Route::get('/students', [SisStudentController::class, 'index'])
                ->middleware('permission:sis.students.view')
                ->name('students.index');
            Route::get('/students/create', [SisStudentController::class, 'create'])
                ->middleware('permission:sis.students.create')
                ->name('students.create');
            Route::post('/students', [SisStudentController::class, 'store'])
                ->middleware('permission:sis.students.create')
                ->name('students.store');
            Route::get('/students/{student}', [SisStudentController::class, 'show'])
                ->middleware('permission:sis.students.view')
                ->name('students.show');
            Route::get('/students/{student}/edit', [SisStudentController::class, 'edit'])
                ->middleware('permission:sis.students.update')
                ->name('students.edit');
            Route::match(['put', 'patch'], '/students/{student}', [SisStudentController::class, 'update'])
                ->middleware('permission:sis.students.update')
                ->name('students.update');
            Route::delete('/students/{student}', [SisStudentController::class, 'destroy'])
                ->middleware('permission:sis.students.delete')
                ->name('students.destroy');

            Route::get('/guardians', [SisGuardianController::class, 'index'])
                ->middleware('permission:sis.guardians.view')
                ->name('guardians.index');
            Route::get('/guardians/create', [SisGuardianController::class, 'create'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.create');
            Route::post('/guardians', [SisGuardianController::class, 'store'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.store');
            Route::get('/guardians/{guardian}', [SisGuardianController::class, 'show'])
                ->middleware('permission:sis.guardians.view')
                ->name('guardians.show');
            Route::get('/guardians/{guardian}/edit', [SisGuardianController::class, 'edit'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.edit');
            Route::match(['put', 'patch'], '/guardians/{guardian}', [SisGuardianController::class, 'update'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.update');
            Route::delete('/guardians/{guardian}', [SisGuardianController::class, 'destroy'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.destroy');

            Route::post('/students/{student}/guardians/attach', [SisGuardianController::class, 'attach'])
                ->middleware('permission:sis.guardians.update')
                ->name('students.guardians.attach');
            Route::delete('/students/{student}/guardians/{guardian}/detach', [SisGuardianController::class, 'detach'])
                ->middleware('permission:sis.guardians.update')
                ->name('students.guardians.detach');
            Route::patch('/guardians/{guardian}/contact', [SisGuardianController::class, 'updateContact'])
                ->middleware('permission:sis.guardians.update')
                ->name('guardians.contact.update');

            Route::post('/students/{student}/enrollments/promote', [SisEnrollmentController::class, 'promote'])
                ->middleware('permission:sis.enrollments.manage')
                ->name('enrollments.promote');
            Route::patch('/enrollments/{enrollment}/section', [SisEnrollmentController::class, 'changeSection'])
                ->middleware('permission:sis.enrollments.manage')
                ->name('enrollments.section');
            Route::patch('/enrollments/{enrollment}/roll-no', [SisEnrollmentController::class, 'setRollNo'])
                ->middleware('permission:sis.enrollments.manage')
                ->name('enrollments.roll-no');

            Route::get('/students/{student}/medical', [SisMedicalProfileController::class, 'show'])
                ->middleware('permission:sis.medical.view')
                ->name('medical.show');
            Route::patch('/students/{student}/medical', [SisMedicalProfileController::class, 'update'])
                ->middleware('permission:sis.medical.update')
                ->name('medical.update');

            Route::get('/discipline', [SisDisciplineController::class, 'index'])
                ->middleware('permission:sis.discipline.view')
                ->name('discipline.index');
            Route::post('/students/{student}/discipline', [SisDisciplineController::class, 'store'])
                ->middleware('permission:sis.discipline.create')
                ->name('discipline.store');
            Route::post('/discipline/{incident}/approve', [SisDisciplineController::class, 'approve'])
                ->middleware('permission:sis.discipline.approve')
                ->name('discipline.approve');
            Route::post('/discipline/{incident}/reject', [SisDisciplineController::class, 'reject'])
                ->middleware('permission:sis.discipline.approve')
                ->name('discipline.reject');

            Route::get('/students/{student}/documents', [SisDocumentController::class, 'index'])
                ->middleware('permission:sis.students.view')
                ->name('documents.index');
            Route::post('/students/{student}/documents', [SisDocumentController::class, 'store'])
                ->middleware('permission:sis.documents.upload')
                ->name('documents.store');
            Route::post('/documents/{document}/verify', [SisDocumentController::class, 'verify'])
                ->middleware('permission:sis.documents.verify')
                ->name('documents.verify');

            Route::get('/students/{student}/achievements', [SisAchievementController::class, 'index'])
                ->middleware('permission:sis.students.view')
                ->name('achievements.index');
            Route::post('/students/{student}/achievements', [SisAchievementController::class, 'store'])
                ->middleware('permission:sis.notes.create')
                ->name('achievements.store');

            Route::get('/students/{student}/activities', [SisActivityController::class, 'index'])
                ->middleware('permission:sis.students.view')
                ->name('activities.index');
            Route::post('/students/{student}/activities', [SisActivityController::class, 'store'])
                ->middleware('permission:sis.notes.create')
                ->name('activities.store');

            Route::get('/students/{student}/notes', [SisNoteController::class, 'index'])
                ->middleware('permission:sis.notes.view')
                ->name('notes.index');
            Route::post('/students/{student}/notes', [SisNoteController::class, 'store'])
                ->middleware('permission:sis.notes.create')
                ->name('notes.store');
        });
    });

    Route::prefix('principal')->name('principal.')->middleware('role:principal')->group(function () {
        Route::get('/teachers', [TeacherScheduleController::class, 'principalIndex'])
            ->middleware('permission:teacher.view')
            ->name('teachers.index');
        Route::get('/teachers/{teacher}/schedule', [TeacherScheduleController::class, 'principalShow'])
            ->middleware('permission:teacher.schedule.view')
            ->name('teachers.schedule');
        Route::post('/teachers/{teacher}/assign', [TeacherScheduleController::class, 'assign'])
            ->middleware('permission:teacher.assignments.manage')
            ->name('teachers.assign');
        Route::get('/teacher-reports', [TeacherReportController::class, 'principalIndex'])
            ->middleware('permission:teacher.reports.view')
            ->name('teacher-reports.index');
        Route::post('/teacher-reports/{report}/approve', [TeacherReportController::class, 'approve'])
            ->middleware('permission:teacher.reports.approve')
            ->name('teacher-reports.approve');

        // Academics manage
        Route::get('/classes', [PrincipalClassController::class, 'index'])
            ->middleware('permission:academics.classes.view')
            ->name('classes.index');
        Route::post('/classes', [PrincipalClassController::class, 'store'])
            ->middleware('permission:academics.classes.manage')
            ->name('classes.store');
        Route::delete('/classes/{schoolClass}', [PrincipalClassController::class, 'destroy'])
            ->middleware('permission:academics.classes.manage')
            ->name('classes.destroy');
        Route::post('/classes/sections', [PrincipalClassController::class, 'storeSection'])
            ->middleware('permission:academics.sections.manage')
            ->name('classes.sections.store');
        Route::post('/classes/subjects', [PrincipalClassController::class, 'storeSubject'])
            ->middleware('permission:academics.subjects.manage')
            ->name('classes.subjects.store');
        Route::post('/classes/assignments', [PrincipalClassController::class, 'storeTeacherAssignment'])
            ->middleware('permission:academics.timetable.manage')
            ->name('classes.assignments.store');
        Route::post('/classes/class-teachers', [PrincipalClassController::class, 'storeClassTeacher'])
            ->middleware('permission:academics.timetable.manage')
            ->name('classes.class-teachers.store');
        Route::post('/classes/role-assignments', [PrincipalClassController::class, 'storeRoleAssignment'])
            ->middleware('permission:academics.timetable.manage')
            ->name('classes.role-assignments.store');

        Route::get('/timetable', [PrincipalTimetableController::class, 'index'])
            ->middleware('permission:academics.timetable.view')
            ->name('timetable.index');
        Route::post('/timetable', [PrincipalTimetableController::class, 'store'])
            ->middleware('permission:academics.timetable.manage')
            ->name('timetable.store');
        Route::patch('/timetable/{entry}', [PrincipalTimetableController::class, 'update'])
            ->middleware('permission:academics.timetable.manage')
            ->name('timetable.update');
        Route::delete('/timetable/{entry}', [PrincipalTimetableController::class, 'destroy'])
            ->middleware('permission:academics.timetable.manage')
            ->name('timetable.destroy');

        Route::get('/lesson-planner', [LessonPlannerController::class, 'index'])
            ->name('lesson-planner.index');
        Route::post('/lesson-planner/generate', [LessonPlannerController::class, 'generate'])
            ->name('lesson-planner.generate');
        Route::post('/lesson-planner/{entry}/presentation', [LessonPlannerController::class, 'generatePresentation'])
            ->name('lesson-planner.presentation');
        Route::post('/lesson-planner/{entry}/quiz', [LessonPlannerController::class, 'generateQuiz'])
            ->name('lesson-planner.quiz');

        // Attendance oversight
        Route::get('/attendance', [PrincipalAttendanceController::class, 'index'])
            ->middleware('permission:attendance.view')
            ->name('attendance.index');
        Route::get('/attendance/reports', [PrincipalAttendanceController::class, 'reports'])
            ->middleware('permission:attendance.reports')
            ->name('attendance.reports');
        Route::get('/attendance/reports/compliance', [PrincipalAttendanceController::class, 'compliance'])
            ->middleware('permission:attendance.reports')
            ->name('attendance.reports.compliance');
        Route::patch('/attendance/mode', [PrincipalAttendanceController::class, 'updateMode'])
            ->middleware('permission:attendance.lock')
            ->name('attendance.mode.update');
        Route::post('/attendance/{session}/lock', [PrincipalAttendanceController::class, 'lock'])
            ->middleware('permission:attendance.lock')
            ->name('attendance.lock');

        // Exams and marks
        Route::get('/exams', [PrincipalExamController::class, 'index'])
            ->middleware('permission:exams.view')
            ->name('exams.index');
        Route::post('/exams', [PrincipalExamController::class, 'store'])
            ->middleware('permission:exams.manage')
            ->name('exams.store');
        Route::post('/exams/subjects', [PrincipalExamController::class, 'storeSubjectConfig'])
            ->middleware('permission:exams.manage')
            ->name('exams.subjects.store');

        Route::get('/marks', [PrincipalMarkController::class, 'index'])
            ->middleware('permission:marks.view')
            ->name('marks.index');
        Route::patch('/marks/{mark}', [PrincipalMarkController::class, 'update'])
            ->middleware('permission:marks.edit')
            ->name('marks.update');
        Route::post('/marks/{mark}/lock', [PrincipalMarkLockController::class, 'store'])
            ->middleware('permission:marks.lock')
            ->name('marks.lock');
        Route::delete('/marks/{mark}/lock', [PrincipalMarkLockController::class, 'destroy'])
            ->middleware('permission:marks.lock')
            ->name('marks.unlock');

        // Teacher performance dashboard
        Route::get('/performance', [TeacherPerformanceController::class, 'index'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.index');
        Route::get('/performance/data', [TeacherPerformanceController::class, 'data'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.data');
        Route::get('/performance/workload', [TeacherPerformanceController::class, 'workload'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.workload');
        Route::get('/performance/compliance', [TeacherPerformanceController::class, 'compliance'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.compliance');
        Route::get('/performance/pending-reports', [TeacherPerformanceController::class, 'pendingReports'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.pending-reports');
        Route::get('/performance/overview', [TeacherPerformanceController::class, 'overview'])
            ->middleware('permission:teacher.performance.view')
            ->name('performance.overview');

        // Report card workflow
        Route::post('/report-cards/{reportCard}/approve', [ReportCardWorkflowController::class, 'approve'])
            ->middleware('permission:reportcards.approve')
            ->name('reportcards.approve');
        Route::post('/report-cards/{reportCard}/publish', [ReportCardWorkflowController::class, 'publish'])
            ->middleware('permission:reportcards.publish')
            ->name('reportcards.publish');

        // Principal SIS view/approval routes
        Route::prefix('sis')->name('sis.')->group(function () {
            Route::get('/students', [SisStudentController::class, 'index'])
                ->middleware('permission:sis.students.view')
                ->name('students.index');
            Route::get('/students/{student}', [SisStudentController::class, 'show'])
                ->middleware('permission:sis.students.view')
                ->name('students.show');
            Route::post('/discipline/{incident}/approve', [SisDisciplineController::class, 'approve'])
                ->middleware('permission:sis.discipline.approve')
                ->name('discipline.approve');
            Route::post('/discipline/{incident}/reject', [SisDisciplineController::class, 'reject'])
                ->middleware('permission:sis.discipline.approve')
                ->name('discipline.reject');
        });
    });

    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/my-schedule', [TeacherScheduleController::class, 'mySchedule'])
            ->middleware('permission:teacher.schedule.view')
            ->name('my-schedule');
        Route::get('/reports', [TeacherReportController::class, 'index'])
            ->middleware('permission:teacher.reports.view')
            ->name('reports.index');
        Route::get('/reports/create', [TeacherReportController::class, 'create'])
            ->middleware('permission:teacher.reports.create')
            ->name('reports.create');
        Route::post('/reports', [TeacherReportController::class, 'store'])
            ->middleware('permission:teacher.reports.create')
            ->name('reports.store');
        Route::post('/reports/{report}/submit', [TeacherReportController::class, 'submit'])
            ->middleware('permission:teacher.reports.create')
            ->name('reports.submit');

        Route::get('/timetable', [TeacherTimetableController::class, 'index'])
            ->middleware('permission:academics.timetable.view')
            ->name('timetable.index');

        Route::get('/lesson-planner', [LessonPlannerController::class, 'index'])
            ->name('lesson-planner.index');
        Route::post('/lesson-planner/generate', [LessonPlannerController::class, 'generate'])
            ->name('lesson-planner.generate');
        Route::post('/lesson-planner/{entry}/presentation', [LessonPlannerController::class, 'generatePresentation'])
            ->name('lesson-planner.presentation');
        Route::post('/lesson-planner/{entry}/quiz', [LessonPlannerController::class, 'generateQuiz'])
            ->name('lesson-planner.quiz');

        Route::get('/attendance', [TeacherAttendanceController::class, 'index'])
            ->middleware('permission:attendance.view')
            ->name('attendance.index');
        Route::post('/attendance/start', [TeacherAttendanceController::class, 'start'])
            ->middleware('permission:attendance.mark')
            ->name('attendance.start');
        Route::get('/attendance/{session}', [TeacherAttendanceController::class, 'show'])
            ->middleware('permission:attendance.view')
            ->name('attendance.show');
        Route::post('/attendance/{session}/mark', [TeacherAttendanceController::class, 'mark'])
            ->middleware('permission:attendance.mark|attendance.edit')
            ->name('attendance.mark');
        Route::post('/attendance/{session}/submit', [TeacherAttendanceController::class, 'submit'])
            ->middleware('permission:attendance.mark')
            ->name('attendance.submit');

        Route::get('/marks', [TeacherMarkController::class, 'index'])
            ->middleware('permission:marks.view')
            ->name('marks.index');
        Route::post('/marks', [TeacherMarkController::class, 'store'])
            ->middleware('permission:marks.enter')
            ->name('marks.store');
        Route::post('/marks/exam-request', [TeacherMarkController::class, 'requestExamCreation'])
            ->middleware('permission:marks.enter')
            ->name('marks.exam-request');
        Route::patch('/marks/{mark}', [TeacherMarkController::class, 'update'])
            ->middleware('permission:marks.edit')
            ->name('marks.update');

        Route::post('/report-cards/generate', [TeacherReportCardController::class, 'generate'])
            ->middleware('permission:reportcards.generate')
            ->name('reportcards.generate');
        Route::post('/report-cards/{reportCard}/review', [ReportCardWorkflowController::class, 'review'])
            ->middleware('permission:reportcards.review')
            ->name('reportcards.review');

        Route::prefix('sis')->name('sis.')->group(function () {
            Route::get('/students', [SisStudentController::class, 'teacherIndex'])
                ->middleware('permission:sis.students.view')
                ->name('students.index');
            Route::get('/students/{student}', [SisStudentController::class, 'show'])
                ->middleware('permission:sis.students.view')
                ->name('students.show');
            Route::post('/students/{student}/discipline', [SisDisciplineController::class, 'store'])
                ->middleware('permission:sis.discipline.create')
                ->name('discipline.store');
        });
    });

    Route::prefix('accounts')->name('accounts.')->middleware('role:accounts')->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])
            ->middleware('permission:fees.view')
            ->name('fees.index');
        Route::post('/fees', [FeeController::class, 'store'])
            ->middleware('permission:fees.invoice.create')
            ->name('fees.store');
        Route::patch('/fees/{feeInvoice}', [FeeController::class, 'update'])
            ->middleware('permission:fees.invoice.update')
            ->name('fees.update');
        Route::post('/fees/{feeInvoice}/payments', [FeeController::class, 'recordPayment'])
            ->middleware('permission:fees.payment.record')
            ->name('fees.payments.store');
        Route::get('/fees/reports', [FeeController::class, 'index'])
            ->middleware('permission:fees.reports')
            ->name('fees.reports');

        Route::get('/payroll', [PayrollController::class, 'index'])
            ->middleware('permission:payroll.view')
            ->name('payroll.index');
        Route::post('/payroll/runs', [PayrollController::class, 'generateRun'])
            ->middleware('permission:payroll.run')
            ->name('payroll.runs.store');
        Route::post('/payroll', [PayrollController::class, 'store'])
            ->middleware('permission:payroll.run')
            ->name('payroll.store');
        Route::patch('/payroll/{payroll}', [PayrollController::class, 'update'])
            ->middleware('permission:payroll.edit')
            ->name('payroll.update');
        Route::get('/payroll/{payroll}/payslip', [PayrollController::class, 'show'])
            ->middleware('permission:payroll.payslip.view')
            ->name('payroll.payslip');
        Route::get('/payroll/{payroll}/payslip/pdf', [PayrollController::class, 'downloadPdf'])
            ->middleware('permission:payroll.payslip.generate')
            ->name('payroll.payslip.pdf');
        Route::get('/payroll/runs/{payrollRun}/items/{payrollItem}/payslip/pdf', [PayrollController::class, 'downloadRunItemPdf'])
            ->middleware('permission:payroll.payslip.generate')
            ->name('payroll.runs.items.payslip.pdf');

        Route::prefix('sis')->name('sis.')->group(function () {
            Route::get('/students', [SisStudentController::class, 'accountsIndex'])
                ->middleware('permission:sis.students.view')
                ->name('students.index');
        });
    });

    Route::prefix('portal')->name('portal.')->middleware('role:parent')->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'index'])
            ->middleware('permission:portal.view')
            ->name('dashboard');
    });

    Route::prefix('parent')->name('parent.')->group(function () {
        Route::get('/attendance', [PortalParentAttendanceController::class, 'index'])
            ->middleware('permission:parent.attendance.view')
            ->name('attendance.index');
        Route::get('/attendance/{student}', [PortalParentAttendanceController::class, 'show'])
            ->middleware('permission:parent.attendance.view')
            ->name('attendance.show');

        Route::get('/report-cards', [PortalParentReportCardController::class, 'index'])
            ->middleware('role:parent')
            ->name('report-cards.index');
        Route::get('/report-cards/{reportCard}', [PortalParentReportCardController::class, 'show'])
            ->middleware('role:parent')
            ->name('report-cards.show');
    });
});

require __DIR__.'/auth.php';
