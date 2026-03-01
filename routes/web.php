<?php

use App\Http\Controllers\Accounts\FeeController;
use App\Http\Controllers\Accounts\PayrollController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\TeacherManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Principal\AttendanceController as PrincipalAttendanceController;
use App\Http\Controllers\Principal\ClassController as PrincipalClassController;
use App\Http\Controllers\Principal\ExamController as PrincipalExamController;
use App\Http\Controllers\Principal\MarkController as PrincipalMarkController;
use App\Http\Controllers\Principal\TeacherPerformanceController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Teacher\MarkController as TeacherMarkController;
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

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->middleware('permission:users.manage')->name('users.destroy');

        Route::get('/students', [StudentManagementController::class, 'index'])->middleware('permission:students.view')->name('students.index');
        Route::post('/students', [StudentManagementController::class, 'store'])->middleware('permission:students.create')->name('students.store');
        Route::patch('/students/{student}', [StudentManagementController::class, 'update'])->middleware('permission:students.edit')->name('students.update');
        Route::delete('/students/{student}', [StudentManagementController::class, 'destroy'])->middleware('permission:students.delete')->name('students.destroy');

        Route::get('/teachers', [TeacherManagementController::class, 'index'])->middleware('permission:teachers.view')->name('teachers.index');
        Route::post('/teachers', [TeacherManagementController::class, 'store'])->middleware('permission:teachers.create')->name('teachers.store');
        Route::patch('/teachers/{teacher}', [TeacherManagementController::class, 'update'])->middleware('permission:teachers.edit')->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherManagementController::class, 'destroy'])->middleware('permission:teachers.delete')->name('teachers.destroy');
    });

    Route::prefix('principal')->name('principal.')->middleware('role:principal')->group(function () {
        Route::get('/classes', [PrincipalClassController::class, 'index'])->middleware('permission:classes.manage')->name('classes.index');
        Route::post('/classes', [PrincipalClassController::class, 'store'])->middleware('permission:classes.manage')->name('classes.store');
        Route::post('/classes/sections', [PrincipalClassController::class, 'storeSection'])->middleware('permission:sections.manage')->name('classes.sections.store');
        Route::post('/classes/subjects', [PrincipalClassController::class, 'storeSubject'])->middleware('permission:subjects.manage')->name('classes.subjects.store');
        Route::post('/classes/assignments', [PrincipalClassController::class, 'storeTeacherAssignment'])->middleware('permission:assignments.manage')->name('classes.assignments.store');
        Route::post('/classes/class-teachers', [PrincipalClassController::class, 'storeClassTeacher'])->middleware('permission:assignments.manage')->name('classes.class-teachers.store');
        Route::delete('/classes/{schoolClass}', [PrincipalClassController::class, 'destroy'])->middleware('permission:classes.manage')->name('classes.destroy');

        Route::get('/attendance', [PrincipalAttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.index');

        Route::get('/exams', [PrincipalExamController::class, 'index'])->middleware('permission:marks.edit')->name('exams.index');
        Route::post('/exams', [PrincipalExamController::class, 'store'])->middleware('permission:marks.edit')->name('exams.store');
        Route::post('/exams/subjects', [PrincipalExamController::class, 'storeSubjectConfig'])->middleware('permission:marks.edit')->name('exams.subjects.store');

        Route::get('/marks', [PrincipalMarkController::class, 'index'])->middleware('permission:marks.override')->name('marks.index');
        Route::patch('/marks/{mark}', [PrincipalMarkController::class, 'update'])->middleware('permission:marks.override')->name('marks.update');

        Route::get('/performance', [TeacherPerformanceController::class, 'index'])->middleware('permission:performance.view')->name('performance.index');
        Route::get('/performance/data', [TeacherPerformanceController::class, 'data'])->middleware('permission:performance.view')->name('performance.data');
    });

    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/attendance', [TeacherAttendanceController::class, 'index'])->middleware('permission:attendance.mark')->name('attendance.index');
        Route::post('/attendance', [TeacherAttendanceController::class, 'store'])->middleware('permission:attendance.mark')->name('attendance.store');

        Route::get('/marks', [TeacherMarkController::class, 'index'])->middleware('permission:marks.enter')->name('marks.index');
        Route::post('/marks', [TeacherMarkController::class, 'store'])->middleware('permission:marks.enter')->name('marks.store');
        Route::patch('/marks/{mark}', [TeacherMarkController::class, 'update'])->middleware('permission:marks.edit')->name('marks.update');
    });

    Route::prefix('accounts')->name('accounts.')->middleware('role:accounts')->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])->middleware('permission:fees.view')->name('fees.index');
        Route::post('/fees', [FeeController::class, 'store'])->middleware('permission:fees.manage')->name('fees.store');
        Route::patch('/fees/{feeInvoice}', [FeeController::class, 'update'])->middleware('permission:fees.manage')->name('fees.update');
        Route::post('/fees/{feeInvoice}/payments', [FeeController::class, 'recordPayment'])->middleware('permission:fees.manage')->name('fees.payments.store');

        Route::get('/payroll', [PayrollController::class, 'index'])->middleware('permission:payroll.manage')->name('payroll.index');
        Route::post('/payroll/runs', [PayrollController::class, 'generateRun'])->middleware('permission:payroll.manage')->name('payroll.runs.store');
        Route::get('/payroll/runs/{payrollRun}/items/{payrollItem}/payslip/pdf', [PayrollController::class, 'downloadRunItemPdf'])
            ->middleware('permission:payslips.export')
            ->name('payroll.runs.items.payslip.pdf');
        Route::post('/payroll', [PayrollController::class, 'store'])->middleware('permission:payroll.manage')->name('payroll.store');
        Route::patch('/payroll/{payroll}', [PayrollController::class, 'update'])->middleware('permission:payroll.manage')->name('payroll.update');
        Route::get('/payroll/{payroll}/payslip', [PayrollController::class, 'show'])->middleware('permission:payslips.export')->name('payroll.payslip');
        Route::get('/payroll/{payroll}/payslip/pdf', [PayrollController::class, 'downloadPdf'])->middleware('permission:payslips.export')->name('payroll.payslip.pdf');
    });

    Route::prefix('portal')->name('portal.')->middleware('role:parent')->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'index'])->middleware('permission:portal.view')->name('dashboard');
    });
});

require __DIR__.'/auth.php';
