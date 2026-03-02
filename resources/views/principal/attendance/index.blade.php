<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Attendance Oversight</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Attendance Mode</h3>
                        <p class="text-sm text-gray-600">
                            Choose one system for the whole school.
                            <span class="font-medium">{{ $attendanceMode === 'period_wise' ? 'Period-wise mode is active.' : 'Morning-only mode is active (default).' }}</span>
                        </p>
                    </div>

                    <form method="POST" action="{{ route('principal.attendance.mode.update') }}" class="inline-flex rounded-lg border border-gray-200 p-1 bg-gray-50">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            name="attendance_mode"
                            value="morning"
                            class="px-4 py-2 text-sm rounded-md {{ $attendanceMode === 'morning' ? 'bg-emerald-600 text-white' : 'text-gray-700 hover:bg-white' }}"
                        >
                            Morning Attendance
                        </button>
                        <button
                            type="submit"
                            name="attendance_mode"
                            value="period_wise"
                            class="px-4 py-2 text-sm rounded-md {{ $attendanceMode === 'period_wise' ? 'bg-indigo-600 text-white' : 'text-gray-700 hover:bg-white' }}"
                        >
                            Period-wise Attendance
                        </button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Total Sessions</p>
                    <p class="text-2xl font-semibold">{{ $summary['total_sessions'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Draft Sessions</p>
                    <p class="text-2xl font-semibold">{{ $summary['draft_sessions'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Submitted Sessions</p>
                    <p class="text-2xl font-semibold">{{ $summary['submitted_sessions'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Locked Sessions</p>
                    <p class="text-2xl font-semibold text-amber-600">{{ $summary['locked_sessions'] }}</p>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Teacher Attendance Compliance</h3>
                        <p class="text-sm text-gray-500">On-time means submitted within 10 minutes of period start.</p>
                    </div>
                    <span class="text-xs text-gray-500">Auto-updates on filter change</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div class="rounded border border-gray-200 bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Average On-Time %</p>
                        <p id="complianceAvgOnTime" class="text-2xl font-semibold text-emerald-600">--</p>
                    </div>
                    <div class="rounded border border-gray-200 bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Late Submissions</p>
                        <p id="complianceLateTotal" class="text-2xl font-semibold text-amber-600">--</p>
                    </div>
                    <div class="rounded border border-gray-200 bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Missing Sessions</p>
                        <p id="complianceMissingTotal" class="text-2xl font-semibold text-red-600">--</p>
                    </div>
                    <div class="rounded border border-gray-200 bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Teachers in Scope</p>
                        <p id="complianceTeacherCount" class="text-2xl font-semibold text-gray-900">--</p>
                    </div>
                </div>

                <div class="mt-6">
                    <canvas id="teacherComplianceChart" height="95"></canvas>
                    <p id="teacherComplianceEmpty" class="mt-3 hidden text-sm text-gray-500">No compliance data for selected filters.</p>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <form id="principalAttendanceFilterForm" method="GET" class="grid grid-cols-1 md:grid-cols-7 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Date From</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Date To</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="class_id" class="w-full rounded border-gray-300">
                            <option value="">All classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((int) ($filters['class_id'] ?? 0) === $class->id)>
                                    {{ $class->name }} {{ $class->section }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Section</label>
                        <select name="section_id" class="w-full rounded border-gray-300">
                            <option value="">All sections</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) ($filters['section_id'] ?? 0) === $section->id)>
                                    {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Teacher</label>
                        <select name="teacher_id" class="w-full rounded border-gray-300">
                            <option value="">All teachers</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected((int) ($filters['teacher_id'] ?? 0) === $teacher->id)>
                                    {{ $teacher->user?->name ?? $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Status</label>
                        <select name="status" class="w-full rounded border-gray-300">
                            <option value="">All</option>
                            @foreach (['draft', 'submitted', 'locked'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Period</label>
                        <select name="period_id" class="w-full rounded border-gray-300">
                            <option value="">All periods</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected((int) ($filters['period_id'] ?? 0) === $period->id)>
                                    {{ $period->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-7 flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply Filters</button>
                        <a href="{{ route('principal.attendance.index') }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Reset</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Section</th>
                            <th class="px-3 py-2 text-left">Period</th>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Records</th>
                            <th class="px-3 py-2 text-left">Session Status</th>
                            <th class="px-3 py-2 text-left">Marked By</th>
                            <th class="px-3 py-2 text-left">Lock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ optional($session->attendance_date ?? $session->date)->format('Y-m-d') ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->schoolClass?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->section?->name ?? $session->schoolClass?->section ?? 'N/A' }}</td>
                                <td class="px-3 py-2">
                                    {{ $session->period?->name ?? 'N/A' }}
                                    @if ($session->period)
                                        <div class="text-xs text-gray-500">{{ substr($session->period->start_time, 0, 5) }} - {{ substr($session->period->end_time, 0, 5) }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ $session->subject?->name ?? 'General' }}</td>
                                <td class="px-3 py-2">
                                    <div>Total: {{ $session->records_count }}</div>
                                    <div class="text-xs text-gray-500">
                                        P: {{ $session->present_count }},
                                        A: {{ $session->absent_count }},
                                        L: {{ $session->late_count }},
                                        Lv: {{ $session->leave_count }}
                                    </div>
                                </td>
                                <td class="px-3 py-2 capitalize">{{ $session->status ?? 'draft' }}</td>
                                <td class="px-3 py-2">{{ $session->teacher?->user?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">
                                    @if (($session->status ?? 'draft') !== 'locked')
                                        <form method="POST" action="{{ route('principal.attendance.lock', $session) }}">
                                            @csrf
                                            <button class="px-3 py-1 bg-amber-600 text-white rounded text-xs">Lock</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-green-700 bg-green-100 px-2 py-1 rounded">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-3 py-3 text-gray-500">No attendance sessions found for selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $sessions->links() }}</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (() => {
            const endpoint = @json(route('principal.attendance.reports.compliance'));
            const filterForm = document.getElementById('principalAttendanceFilterForm');
            const chartCanvas = document.getElementById('teacherComplianceChart');
            const emptyState = document.getElementById('teacherComplianceEmpty');

            if (!filterForm || !chartCanvas || typeof Chart === 'undefined') {
                return;
            }

            const avgOnTimeNode = document.getElementById('complianceAvgOnTime');
            const lateNode = document.getElementById('complianceLateTotal');
            const missingNode = document.getElementById('complianceMissingTotal');
            const teacherCountNode = document.getElementById('complianceTeacherCount');

            const updateSummaryCards = (summary) => {
                avgOnTimeNode.textContent = `${Number(summary?.average_on_time_percentage ?? 0).toFixed(2)}%`;
                lateNode.textContent = String(summary?.late_submissions ?? 0);
                missingNode.textContent = String(summary?.missing_sessions ?? 0);
                teacherCountNode.textContent = String(summary?.teachers ?? 0);
            };

            const chart = new Chart(chartCanvas, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [
                        {
                            type: 'line',
                            label: 'On-Time %',
                            data: [],
                            borderColor: 'rgba(16, 185, 129, 0.95)',
                            backgroundColor: 'rgba(16, 185, 129, 0.2)',
                            yAxisID: 'yPercent',
                            tension: 0.25,
                        },
                        {
                            label: 'Missing Sessions',
                            data: [],
                            backgroundColor: 'rgba(239, 68, 68, 0.75)',
                            yAxisID: 'yCount',
                        },
                        {
                            label: 'Late Submissions',
                            data: [],
                            backgroundColor: 'rgba(245, 158, 11, 0.75)',
                            yAxisID: 'yCount',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        yPercent: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            max: 100,
                            title: { display: true, text: 'On-Time %' },
                        },
                        yCount: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            title: { display: true, text: 'Session Count' },
                            grid: { drawOnChartArea: false },
                        },
                    },
                },
            });

            const loadCompliance = async () => {
                const params = new URLSearchParams(new FormData(filterForm));
                params.set('on_time_window', '10');

                try {
                    const response = await fetch(`${endpoint}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Compliance fetch failed');
                    }

                    const payload = await response.json();
                    const labels = payload?.chart?.labels ?? [];
                    const onTime = payload?.chart?.on_time_percentage ?? [];
                    const missing = payload?.chart?.missing_sessions ?? [];
                    const late = payload?.chart?.late_submissions ?? [];

                    chart.data.labels = labels;
                    chart.data.datasets[0].data = onTime;
                    chart.data.datasets[1].data = missing;
                    chart.data.datasets[2].data = late;
                    chart.update();

                    updateSummaryCards(payload?.summary ?? {});
                    emptyState.classList.toggle('hidden', labels.length > 0);
                } catch (error) {
                    updateSummaryCards({});
                    chart.data.labels = [];
                    chart.data.datasets.forEach((dataset) => dataset.data = []);
                    chart.update();
                    emptyState.classList.remove('hidden');
                }
            };

            filterForm.addEventListener('change', loadCompliance);
            loadCompliance();
        })();
    </script>
</x-app-layout>
