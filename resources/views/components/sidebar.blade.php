@php
    $user = auth()->user();
    $currentRoute = request()->route()?->getName() ?? '';

    $panel = match (true) {
        str_starts_with($currentRoute, 'admin.') => 'admin',
        str_starts_with($currentRoute, 'principal.') => 'principal',
        str_starts_with($currentRoute, 'teacher.') => 'teacher',
        str_starts_with($currentRoute, 'accounts.') => 'accounts',
        str_starts_with($currentRoute, 'portal.') => 'parent',
        str_starts_with($currentRoute, 'parent.') => 'parent',
        default => null,
    };

    if (! $panel) {
        $panel = match (true) {
            $user?->can('parent.attendance.view') => 'parent',
            $user?->can('users.view') || $user?->can('roles.manage') => 'admin',
            $user?->can('fees.view') || $user?->can('payroll.view') => 'accounts',
            $user?->can('teacher.performance.view') || $user?->can('marks.lock') => 'principal',
            default => 'teacher',
        };
    }

    $active = static fn (array $patterns): bool => collect($patterns)->contains(
        static fn (string $pattern): bool => request()->routeIs($pattern)
    );

    $routeFor = static function (array $byPanel, string $panel, string $fallback = 'dashboard'): string {
        $candidate = $byPanel[$panel] ?? null;
        if ($candidate && \Illuminate\Support\Facades\Route::has($candidate)) {
            return route($candidate);
        }

        foreach ($byPanel as $routeName) {
            if ($routeName && \Illuminate\Support\Facades\Route::has($routeName)) {
                return route($routeName);
            }
        }

        return route($fallback);
    };

    $links = [
        'dashboard' => $routeFor([
            'parent' => 'portal.dashboard',
            'admin' => 'dashboard',
            'principal' => 'dashboard',
            'teacher' => 'dashboard',
            'accounts' => 'dashboard',
        ], $panel),
        'parentAttendance' => $routeFor([
            'parent' => 'parent.attendance.index',
        ], $panel),
        'parentReportCards' => $routeFor([
            'parent' => 'parent.report-cards.index',
        ], $panel),
        'students' => $routeFor([
            'admin' => 'admin.sis.students.index',
            'principal' => 'principal.sis.students.index',
            'teacher' => 'teacher.sis.students.index',
            'accounts' => 'accounts.sis.students.index',
        ], $panel),
        'guardians' => $routeFor([
            'admin' => 'admin.sis.guardians.index',
            'principal' => 'principal.sis.students.index',
            'teacher' => 'teacher.sis.students.index',
            'accounts' => 'accounts.sis.students.index',
        ], $panel),
        'classes' => $routeFor([
            'principal' => 'principal.classes.index',
            'admin' => 'dashboard',
        ], $panel),
        'sections' => $routeFor([
            'principal' => 'principal.classes.index',
            'admin' => 'dashboard',
        ], $panel).'?tab=sections',
        'subjects' => $routeFor([
            'principal' => 'principal.classes.index',
            'admin' => 'dashboard',
        ], $panel).'?tab=subjects',
        'timetable' => $routeFor([
            'principal' => 'principal.timetable.index',
            'teacher' => 'teacher.timetable.index',
            'admin' => 'dashboard',
        ], $panel),
        'teacherSchedules' => $routeFor([
            'admin' => 'admin.teachers.index',
            'principal' => 'principal.teachers.index',
            'teacher' => 'teacher.my-schedule',
        ], $panel),
        'teacherReports' => $routeFor([
            'principal' => 'principal.teacher-reports.index',
            'teacher' => 'teacher.reports.index',
            'admin' => 'dashboard',
        ], $panel),
        'attendance' => $routeFor([
            'teacher' => 'teacher.attendance.index',
            'principal' => 'principal.attendance.index',
            'admin' => 'dashboard',
        ], $panel),
        'attendanceReports' => $routeFor([
            'principal' => 'principal.attendance.reports',
            'admin' => 'dashboard',
        ], $panel),
        'exams' => $routeFor([
            'principal' => 'principal.exams.index',
            'teacher' => 'teacher.marks.index',
            'admin' => 'dashboard',
        ], $panel),
        'marks' => $routeFor([
            'teacher' => 'teacher.marks.index',
            'principal' => 'principal.marks.index',
            'admin' => 'dashboard',
        ], $panel),
        'fees' => $routeFor([
            'accounts' => 'accounts.fees.index',
            'admin' => 'dashboard',
        ], $panel),
        'payroll' => $routeFor([
            'accounts' => 'accounts.payroll.index',
            'admin' => 'dashboard',
        ], $panel),
        'reports' => $routeFor([
            'accounts' => 'accounts.fees.reports',
            'principal' => 'principal.performance.index',
            'teacher' => 'teacher.marks.index',
            'admin' => 'dashboard',
        ], $panel),
        'performance' => $routeFor([
            'principal' => 'principal.performance.index',
            'admin' => 'dashboard',
        ], $panel),
        'users' => $routeFor([
            'admin' => 'admin.users.index',
        ], $panel),
        'settings' => $routeFor([
            'admin' => 'admin.settings.index',
        ], $panel),
        'reportCardTemplates' => $routeFor([
            'admin' => 'admin.report-card-templates.index',
        ], $panel),
    ];

    $showParentAttendance = (bool) $user?->can('parent.attendance.view');
    $showParentReportCards = (bool) $user?->can('viewAny', \App\Models\ReportCard::class);
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 w-72 transform border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
>
    <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
        <a href="{{ $links['dashboard'] }}" class="text-lg font-bold tracking-tight text-slate-900">
            School Manager
        </a>
        <button type="button" class="rounded p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = false">
            <span class="sr-only">Close sidebar</span>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="h-[calc(100vh-4rem)] overflow-y-auto px-4 py-5">
        <p class="px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Main</p>
        <nav class="mt-2 space-y-1">
            <a href="{{ $links['dashboard'] }}"
               class="{{ $active(['dashboard', 'portal.dashboard']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                Dashboard
            </a>
        </nav>

        @if ($showParentAttendance || $showParentReportCards)
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Parent Portal</p>
            <nav class="mt-2 space-y-1">
                @if ($showParentAttendance)
                    <a href="{{ $links['parentAttendance'] }}"
                       class="{{ $active(['parent.attendance.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Attendance
                    </a>
                @endif
                @if ($showParentReportCards)
                    <a href="{{ $links['parentReportCards'] }}"
                       class="{{ $active(['parent.report-cards.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Report Cards
                    </a>
                @endif
            </nav>
        @endif

        @canany(['sis.students.view', 'sis.guardians.view'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">SIS</p>
            <nav class="mt-2 space-y-1">
                @can('sis.students.view')
                    <a href="{{ $links['students'] }}"
                       class="{{ $active(['*.sis.students.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Students
                    </a>
                @endcan
                @can('sis.guardians.view')
                    <a href="{{ $links['guardians'] }}"
                       class="{{ $active(['admin.sis.guardians.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Guardians
                    </a>
                @endcan
            </nav>
        @endcanany

        @canany(['academics.classes.manage', 'academics.sections.manage', 'academics.subjects.manage', 'academics.timetable.view', 'academics.timetable.manage'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Academics</p>
            <nav class="mt-2 space-y-1">
                @can('academics.classes.manage')
                    <a href="{{ $links['classes'] }}"
                       class="{{ $active(['principal.classes.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Classes
                    </a>
                @endcan
                @can('academics.sections.manage')
                    <a href="{{ $links['sections'] }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Sections
                    </a>
                @endcan
                @can('academics.subjects.manage')
                    <a href="{{ $links['subjects'] }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Subjects
                    </a>
                @endcan
                @canany(['academics.timetable.view', 'academics.timetable.manage'])
                    <a href="{{ $links['timetable'] }}"
                       class="{{ $active(['principal.timetable.*', 'teacher.timetable.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Timetable
                    </a>
                @endcanany
            </nav>
        @endcanany

        @canany(['teacher.view', 'teacher.schedule.view', 'teacher.reports.view'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Teachers</p>
            <nav class="mt-2 space-y-1">
                @canany(['teacher.view', 'teacher.schedule.view'])
                    <a href="{{ $links['teacherSchedules'] }}"
                       class="{{ $active(['admin.teachers.*', 'principal.teachers.*', 'teacher.my-schedule']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Teacher Schedules
                    </a>
                @endcanany
                @can('teacher.reports.view')
                    <a href="{{ $links['teacherReports'] }}"
                       class="{{ $active(['teacher.reports.*', 'principal.teacher-reports.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Teacher Reports
                    </a>
                @endcan
            </nav>
        @endcanany

        @canany(['attendance.view', 'attendance.mark', 'attendance.reports'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Attendance</p>
            <nav class="mt-2 space-y-1">
                @can('attendance.view')
                    <a href="{{ $links['attendance'] }}"
                       class="{{ $active(['teacher.attendance.*', 'principal.attendance.index']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Attendance
                    </a>
                @endcan
                @can('attendance.reports')
                    <a href="{{ $links['attendanceReports'] }}"
                       class="{{ $active(['principal.attendance.reports']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Reports
                    </a>
                @endcan
            </nav>
        @endcanany

        @canany(['exams.view', 'exams.manage', 'marks.view', 'marks.enter', 'marks.edit', 'marks.lock'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Exams &amp; Marks</p>
            <nav class="mt-2 space-y-1">
                @canany(['exams.view', 'exams.manage'])
                    <a href="{{ $links['exams'] }}"
                       class="{{ $active(['principal.exams.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Exams
                    </a>
                @endcanany
                @canany(['marks.view', 'marks.enter', 'marks.edit', 'marks.lock'])
                    <a href="{{ $links['marks'] }}"
                       class="{{ $active(['teacher.marks.*', 'principal.marks.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Marks
                    </a>
                @endcanany
            </nav>
        @endcanany

        @canany(['fees.view', 'fees.invoice.create', 'fees.invoice.update', 'fees.payment.record', 'fees.reports'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Fees</p>
            <nav class="mt-2 space-y-1">
                <a href="{{ $links['fees'] }}"
                   class="{{ $active(['accounts.fees.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                    Fees &amp; Billing
                </a>
            </nav>
        @endcanany

        @canany(['payroll.view', 'payroll.run', 'payroll.edit', 'payroll.payslip.generate', 'payroll.payslip.view'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Payroll</p>
            <nav class="mt-2 space-y-1">
                <a href="{{ $links['payroll'] }}"
                   class="{{ $active(['accounts.payroll.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                    Payroll &amp; Payslips
                </a>
            </nav>
        @endcanany

        @canany(['reports.view', 'teacher.performance.view'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Reports</p>
            <nav class="mt-2 space-y-1">
                @can('reports.view')
                    <a href="{{ $links['reports'] }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Reports
                    </a>
                @endcan
                @can('teacher.performance.view')
                    <a href="{{ $links['performance'] }}"
                       class="{{ $active(['principal.performance.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Teacher Performance
                    </a>
                @endcan
            </nav>
        @endcanany

        @canany(['users.view', 'users.create', 'users.update', 'users.delete', 'roles.manage'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">User Management</p>
            <nav class="mt-2 space-y-1">
                <a href="{{ $links['users'] }}"
                   class="{{ $active(['admin.users.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                    Users &amp; Roles
                </a>
            </nav>
        @endcanany

        @canany(['settings.view', 'settings.update', 'academic_year.manage', 'grading_rules.manage'])
            <p class="mt-6 px-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Settings</p>
            <nav class="mt-2 space-y-1">
                <a href="{{ $links['settings'] }}"
                   class="{{ $active(['admin.settings.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                    System Settings
                </a>
                @can('reportcards.template.manage')
                    <a href="{{ $links['reportCardTemplates'] }}"
                       class="{{ $active(['admin.report-card-templates.*']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }} flex items-center rounded-lg px-3 py-2 text-sm font-medium">
                        Report Card Templates
                    </a>
                @endcan
            </nav>
        @endcanany
    </div>
</aside>
