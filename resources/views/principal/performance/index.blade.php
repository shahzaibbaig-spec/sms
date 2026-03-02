<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Teacher Information Dashboard</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">From</label>
                        <input type="date" name="from" value="{{ $from }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">To</label>
                        <input type="date" name="to" value="{{ $to }}" class="w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-2 flex items-end gap-3">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Refresh Dashboard</button>
                        <span class="text-xs text-gray-500">On-time window: 10 minutes from period start</span>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Teachers (Active)</p>
                    <p id="kpi-total-teachers" class="text-2xl font-semibold">{{ $workload['summary']['total_teachers'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Overloaded Teachers</p>
                    <p id="kpi-overloaded-teachers" class="text-2xl font-semibold text-amber-600">{{ $workload['summary']['overloaded_teachers'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Pending Teacher Reports</p>
                    <p id="kpi-pending-reports" class="text-2xl font-semibold text-rose-600">{{ $pendingReports['summary']['pending_count'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Avg Attendance Submission Rate</p>
                    <p id="kpi-submission-rate" class="text-2xl font-semibold">{{ number_format((float) $compliance['summary']['average_submission_rate'], 2) }}%</p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="font-semibold mb-3">Teacher Workload Summary</h3>
                    <canvas id="workloadChart" height="120"></canvas>
                    <p class="mt-3 text-xs text-gray-500">
                        Overload warning triggers when classes per teacher exceed {{ \App\Http\Controllers\Principal\TeacherPerformanceController::OVERLOAD_CLASS_THRESHOLD ?? 6 }}.
                    </p>
                </div>
                <div class="bg-white shadow rounded p-6">
                    <h3 class="font-semibold mb-3">Pending Teacher Reports</h3>
                    <canvas id="pendingReportsChart" height="120"></canvas>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="font-semibold mb-3">Teacher Attendance Compliance</h3>
                    @if (! $compliance['module_available'])
                        <p class="text-sm text-gray-500">Attendance module not available yet.</p>
                    @else
                        <canvas id="complianceChart" height="120"></canvas>
                    @endif
                </div>
                <div class="bg-white shadow rounded p-6">
                    <h3 class="font-semibold mb-3">Teacher Performance Overview</h3>
                    <canvas id="overviewChart" height="120"></canvas>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="font-semibold mb-4">Teacher KPI Table</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Teacher</th>
                            <th class="px-3 py-2 text-left">Classes</th>
                            <th class="px-3 py-2 text-left">Subjects</th>
                            <th class="px-3 py-2 text-left">Attendance Submission %</th>
                            <th class="px-3 py-2 text-left">Report Card Completion %</th>
                            <th class="px-3 py-2 text-left">Class Results Avg %</th>
                            <th class="px-3 py-2 text-left">Performance Score</th>
                            <th class="px-3 py-2 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody id="performance-table-body">
                        @php
                            $workloadByTeacher = collect($workload['teachers'])->keyBy('teacher_id');
                        @endphp
                        @forelse ($overview['teachers'] as $row)
                            @php
                                $workloadRow = $workloadByTeacher[(int) $row['teacher_id']] ?? null;
                                $classCount = (int) ($workloadRow['class_count'] ?? 0);
                                $subjectCount = (int) ($workloadRow['subject_count'] ?? 0);
                                $overloaded = (bool) ($workloadRow['overloaded'] ?? false);
                            @endphp
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $row['teacher_name'] }}</td>
                                <td class="px-3 py-2">{{ $classCount }}</td>
                                <td class="px-3 py-2">{{ $subjectCount }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $row['attendance_submission_rate'], 2) }}%</td>
                                <td class="px-3 py-2">{{ number_format((float) $row['report_card_completion_rate'], 2) }}%</td>
                                <td class="px-3 py-2">{{ number_format((float) $row['class_results_average'], 2) }}%</td>
                                <td class="px-3 py-2 font-semibold">{{ number_format((float) $row['performance_score'], 2) }}</td>
                                <td class="px-3 py-2">
                                    @if ($overloaded)
                                        <span class="px-2 py-1 text-xs rounded bg-amber-100 text-amber-700">Overloaded</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded bg-emerald-100 text-emerald-700">Normal</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-3 text-gray-500">No teacher KPI data available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (() => {
            const from = @json($from);
            const to = @json($to);

            const endpoints = {
                workload: @json(route('principal.performance.workload')),
                compliance: @json(route('principal.performance.compliance')),
                pendingReports: @json(route('principal.performance.pending-reports')),
                overview: @json(route('principal.performance.overview')),
            };

            const initialData = {
                workload: @json($workload),
                compliance: @json($compliance),
                pendingReports: @json($pendingReports),
                overview: @json($overview),
            };

            const fetchJson = async (url) => {
                const response = await fetch(`${url}?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.json();
            };

            const setText = (id, value) => {
                const node = document.getElementById(id);
                if (node) node.textContent = value;
            };

            const number = (value, digits = 2) => Number(value || 0).toFixed(digits);

            const workloadCtx = document.getElementById('workloadChart');
            const pendingCtx = document.getElementById('pendingReportsChart');
            const complianceCtx = document.getElementById('complianceChart');
            const overviewCtx = document.getElementById('overviewChart');

            let workloadChart = null;
            let pendingChart = null;
            let complianceChart = null;
            let overviewChart = null;

            const buildCharts = () => {
                if (workloadCtx) {
                    workloadChart = new Chart(workloadCtx, {
                        type: 'bar',
                        data: {
                            labels: initialData.workload.chart.labels,
                            datasets: [
                                {
                                    label: 'Classes',
                                    data: initialData.workload.chart.class_counts,
                                    backgroundColor: 'rgba(59, 130, 246, 0.75)',
                                },
                                {
                                    label: 'Subjects',
                                    data: initialData.workload.chart.subject_counts,
                                    backgroundColor: 'rgba(16, 185, 129, 0.75)',
                                }
                            ],
                        },
                        options: {
                            responsive: true,
                            scales: { y: { beginAtZero: true } },
                        },
                    });
                }

                if (pendingCtx) {
                    pendingChart = new Chart(pendingCtx, {
                        type: 'doughnut',
                        data: {
                            labels: initialData.pendingReports.chart.labels,
                            datasets: [{
                                data: initialData.pendingReports.chart.counts,
                                backgroundColor: [
                                    'rgba(239, 68, 68, 0.8)',
                                    'rgba(245, 158, 11, 0.8)',
                                    'rgba(59, 130, 246, 0.8)'
                                ]
                            }]
                        },
                        options: { responsive: true },
                    });
                }

                if (complianceCtx) {
                    complianceChart = new Chart(complianceCtx, {
                        type: 'line',
                        data: {
                            labels: initialData.compliance.chart.labels,
                            datasets: [
                                {
                                    label: 'Submission Rate %',
                                    data: initialData.compliance.chart.submission_rate,
                                    borderColor: 'rgba(37, 99, 235, 0.9)',
                                    backgroundColor: 'rgba(37, 99, 235, 0.15)',
                                    tension: 0.3,
                                },
                                {
                                    label: 'On-Time Rate %',
                                    data: initialData.compliance.chart.on_time_rate,
                                    borderColor: 'rgba(5, 150, 105, 0.9)',
                                    backgroundColor: 'rgba(5, 150, 105, 0.15)',
                                    tension: 0.3,
                                }
                            ],
                        },
                        options: {
                            responsive: true,
                            scales: { y: { beginAtZero: true, max: 100 } },
                        },
                    });
                }

                if (overviewCtx) {
                    overviewChart = new Chart(overviewCtx, {
                        type: 'bar',
                        data: {
                            labels: initialData.overview.chart.labels,
                            datasets: [
                                {
                                    label: 'Attendance Submission %',
                                    data: initialData.overview.chart.attendance_submission_rate,
                                    backgroundColor: 'rgba(14, 165, 233, 0.75)',
                                },
                                {
                                    label: 'Report Card Completion %',
                                    data: initialData.overview.chart.report_card_completion_rate,
                                    backgroundColor: 'rgba(249, 115, 22, 0.75)',
                                },
                                {
                                    label: 'Class Results Avg %',
                                    data: initialData.overview.chart.class_results_average,
                                    backgroundColor: 'rgba(34, 197, 94, 0.75)',
                                }
                            ],
                        },
                        options: {
                            responsive: true,
                            scales: { y: { beginAtZero: true, max: 100 } },
                        },
                    });
                }
            };

            const rebuildTable = (overviewPayload, workloadPayload) => {
                const body = document.getElementById('performance-table-body');
                if (!body) return;

                const workloadMap = new Map((workloadPayload.teachers || []).map((row) => [Number(row.teacher_id), row]));
                const rows = overviewPayload.teachers || [];

                if (!rows.length) {
                    body.innerHTML = '<tr><td colspan="8" class="px-3 py-3 text-gray-500">No teacher KPI data available.</td></tr>';
                    return;
                }

                body.innerHTML = rows.map((row) => {
                    const workloadRow = workloadMap.get(Number(row.teacher_id)) || {};
                    const classCount = Number(workloadRow.class_count || 0);
                    const subjectCount = Number(workloadRow.subject_count || 0);
                    const overloaded = Boolean(workloadRow.overloaded);
                    const statusBadge = overloaded
                        ? '<span class="px-2 py-1 text-xs rounded bg-amber-100 text-amber-700">Overloaded</span>'
                        : '<span class="px-2 py-1 text-xs rounded bg-emerald-100 text-emerald-700">Normal</span>';

                    return `
                        <tr class="border-t">
                            <td class="px-3 py-2">${row.teacher_name || 'N/A'}</td>
                            <td class="px-3 py-2">${classCount}</td>
                            <td class="px-3 py-2">${subjectCount}</td>
                            <td class="px-3 py-2">${number(row.attendance_submission_rate)}%</td>
                            <td class="px-3 py-2">${number(row.report_card_completion_rate)}%</td>
                            <td class="px-3 py-2">${number(row.class_results_average)}%</td>
                            <td class="px-3 py-2 font-semibold">${number(row.performance_score)}</td>
                            <td class="px-3 py-2">${statusBadge}</td>
                        </tr>
                    `;
                }).join('');
            };

            const refreshData = async () => {
                try {
                    const [workloadPayload, compliancePayload, pendingPayload, overviewPayload] = await Promise.all([
                        fetchJson(endpoints.workload),
                        fetchJson(endpoints.compliance),
                        fetchJson(endpoints.pendingReports),
                        fetchJson(endpoints.overview),
                    ]);

                    setText('kpi-total-teachers', workloadPayload.summary.total_teachers);
                    setText('kpi-overloaded-teachers', workloadPayload.summary.overloaded_teachers);
                    setText('kpi-pending-reports', pendingPayload.summary.pending_count);
                    setText('kpi-submission-rate', `${number(compliancePayload.summary.average_submission_rate)}%`);

                    if (workloadChart) {
                        workloadChart.data.labels = workloadPayload.chart.labels || [];
                        workloadChart.data.datasets[0].data = workloadPayload.chart.class_counts || [];
                        workloadChart.data.datasets[1].data = workloadPayload.chart.subject_counts || [];
                        workloadChart.update();
                    }

                    if (pendingChart) {
                        pendingChart.data.labels = pendingPayload.chart.labels || [];
                        pendingChart.data.datasets[0].data = pendingPayload.chart.counts || [];
                        pendingChart.update();
                    }

                    if (complianceChart) {
                        complianceChart.data.labels = compliancePayload.chart.labels || [];
                        complianceChart.data.datasets[0].data = compliancePayload.chart.submission_rate || [];
                        complianceChart.data.datasets[1].data = compliancePayload.chart.on_time_rate || [];
                        complianceChart.update();
                    }

                    if (overviewChart) {
                        overviewChart.data.labels = overviewPayload.chart.labels || [];
                        overviewChart.data.datasets[0].data = overviewPayload.chart.attendance_submission_rate || [];
                        overviewChart.data.datasets[1].data = overviewPayload.chart.report_card_completion_rate || [];
                        overviewChart.data.datasets[2].data = overviewPayload.chart.class_results_average || [];
                        overviewChart.update();
                    }

                    rebuildTable(overviewPayload, workloadPayload);
                } catch (error) {
                    // silent retry on next cycle
                }
            };

            buildCharts();
            setInterval(refreshData, 30000);
        })();
    </script>
</x-app-layout>

