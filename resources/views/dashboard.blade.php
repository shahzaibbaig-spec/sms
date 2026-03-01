<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('School Management Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                @if (session('status'))
                    <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">
                        {{ session('status') }}
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Students</p>
                    <p class="text-2xl font-semibold">{{ $summary['students'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Teachers</p>
                    <p class="text-2xl font-semibold">{{ $summary['teachers'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Classes</p>
                    <p class="text-2xl font-semibold">{{ $summary['classes'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Attendance Today</p>
                    <p class="text-2xl font-semibold">{{ $summary['attendanceToday'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Marks Recorded</p>
                    <p class="text-2xl font-semibold">{{ $summary['marksRecorded'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Overdue Fees</p>
                    <p class="text-2xl font-semibold text-red-600">{{ $summary['overdueFees'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Pending Payrolls</p>
                    <p class="text-2xl font-semibold">{{ $summary['pendingPayrolls'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Your Role</p>
                    <p class="text-2xl font-semibold capitalize">{{ $role }}</p>
                </div>
            </div>

            <div class="mt-6 bg-white shadow rounded p-6">
                <h3 class="text-lg font-medium mb-3">Quick Actions</h3>
                <div class="flex flex-wrap gap-3">
                    @if ($role === 'admin')
                        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded">Manage Users</a>
                        <a href="{{ route('admin.students.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded">Manage Students</a>
                        <a href="{{ route('admin.teachers.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded">Manage Teachers</a>
                    @endif

                    @if ($role === 'principal')
                        <a href="{{ route('principal.classes.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Manage Classes</a>
                        <a href="{{ route('principal.exams.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Manage Exams</a>
                        <a href="{{ route('principal.attendance.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">View Attendance</a>
                        <a href="{{ route('principal.marks.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Manage Marks</a>
                        <a href="{{ route('principal.performance.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Teacher Performance</a>
                    @endif

                    @if ($role === 'teacher')
                        <a href="{{ route('teacher.attendance.index') }}" class="px-4 py-2 bg-emerald-600 text-white rounded">Mark Attendance</a>
                        <a href="{{ route('teacher.marks.index') }}" class="px-4 py-2 bg-emerald-600 text-white rounded">Manage Marks</a>
                    @endif

                    @if ($role === 'accounts')
                        <a href="{{ route('accounts.fees.index') }}" class="px-4 py-2 bg-amber-600 text-white rounded">Fee Tracking</a>
                        <a href="{{ route('accounts.payroll.index') }}" class="px-4 py-2 bg-amber-600 text-white rounded">Payroll & Payslips</a>
                    @endif

                    @if ($role === 'parent')
                        <a href="{{ route('portal.dashboard') }}" class="px-4 py-2 bg-violet-600 text-white rounded">Open Student/Parent Portal</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
