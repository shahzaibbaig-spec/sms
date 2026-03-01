<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Teacher Performance</h2>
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
                    <div class="md:col-span-2 flex items-end">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Refresh Graph</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6">
                <h3 class="font-semibold mb-4">Realtime Activity Graph (Attendance + Marks)</h3>
                <canvas id="performanceChart" height="90"></canvas>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Teacher</th>
                            <th class="px-3 py-2 text-left">Attendance Entries</th>
                            <th class="px-3 py-2 text-left">Marks Entries</th>
                            <th class="px-3 py-2 text-left">Late Records</th>
                            <th class="px-3 py-2 text-left">Performance Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teachers as $row)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $row['teacher']->user->name }}</td>
                                <td class="px-3 py-2">{{ $row['attendance'] }}</td>
                                <td class="px-3 py-2">{{ $row['marks'] }}</td>
                                <td class="px-3 py-2">{{ $row['late'] }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $row['score'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-gray-500">No teacher activity found in selected range.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const labels = @json($chartLabels);
        const attendanceData = @json($chartAttendance);
        const marksData = @json($chartMarks);
        const lateData = @json($chartLate);
        const from = @json($from);
        const to = @json($to);
        const dataEndpoint = @json(route('principal.performance.data'));

        const ctx = document.getElementById('performanceChart');
        if (ctx) {
            const chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Attendance Entries',
                            data: attendanceData,
                            backgroundColor: 'rgba(59, 130, 246, 0.7)',
                        },
                        {
                            label: 'Marks Entries',
                            data: marksData,
                            backgroundColor: 'rgba(16, 185, 129, 0.7)',
                        },
                        {
                            label: 'Late Records',
                            data: lateData,
                            backgroundColor: 'rgba(245, 158, 11, 0.7)',
                        }
                    ],
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } },
                }
            });

            const refreshChart = async () => {
                try {
                    const response = await fetch(`${dataEndpoint}?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) return;
                    const payload = await response.json();
                    chart.data.labels = payload.labels ?? [];
                    chart.data.datasets[0].data = payload.attendance ?? [];
                    chart.data.datasets[1].data = payload.marks ?? [];
                    chart.data.datasets[2].data = payload.late ?? [];
                    chart.update();
                } catch (e) {
                    // Keep UI responsive even if polling fails once.
                }
            };

            setInterval(refreshChart, 30000);
        }
    </script>
</x-app-layout>
