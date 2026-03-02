<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentDisciplineIncident;
use App\Models\StudentDocument;
use App\Models\StudentMedicalProfile;
use App\Models\AttendanceSession;
use App\Models\AttendanceRecord;
use App\Models\Mark;
use App\Models\ReportCard;
use App\Models\Teacher;
use App\Models\TeacherReport;
use App\Policies\AttendancePolicy;
use App\Policies\AttendanceSessionPolicy;
use App\Policies\AttendanceRecordPolicy;
use App\Policies\DisciplineIncidentPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\MarksPolicy;
use App\Policies\MedicalProfilePolicy;
use App\Policies\ReportCardPolicy;
use App\Policies\StudentPolicy;
use App\Policies\TeacherPolicy;
use App\Policies\TeacherReportPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Student::class => StudentPolicy::class,
        StudentAttendance::class => AttendancePolicy::class,
        AttendanceSession::class => AttendanceSessionPolicy::class,
        AttendanceRecord::class => AttendanceRecordPolicy::class,
        Mark::class => MarksPolicy::class,
        ReportCard::class => ReportCardPolicy::class,
        StudentMedicalProfile::class => MedicalProfilePolicy::class,
        StudentDisciplineIncident::class => DisciplineIncidentPolicy::class,
        StudentDocument::class => DocumentPolicy::class,
        Teacher::class => TeacherPolicy::class,
        TeacherReport::class => TeacherReportPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
