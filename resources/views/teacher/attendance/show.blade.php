<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Attendance Roster</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-700">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Class</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $class->name }} {{ $class->section }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Section</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $session->section?->name ?? $class->section ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Date</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $attendanceDate }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Period</p>
                        <p class="text-lg font-semibold text-slate-900">
                            {{ $session->period?->name ?? 'N/A' }}
                            @if ($session->period)
                                <span class="text-sm font-medium text-slate-600">
                                    ({{ substr($session->period->start_time, 0, 5) }}-{{ substr($session->period->end_time, 0, 5) }})
                                </span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</p>
                        @php
                            $statusLabel = strtoupper((string) ($session->status ?? 'draft'));
                            $statusClass = match ((string) ($session->status ?? 'draft')) {
                                'locked' => 'bg-red-100 text-red-700',
                                'submitted' => 'bg-indigo-100 text-indigo-700',
                                default => 'bg-amber-100 text-amber-700',
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>
                </div>
                <div class="mt-3 text-sm text-slate-700">
                    <span class="font-semibold">Subject:</span> {{ $session->subject?->name ?? 'General' }}
                </div>
            </div>

            @if ($isLocked)
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    This session is locked. Editing is disabled.
                </div>
            @elseif (! $canEditRoster)
                <div class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-yellow-800">
                    Editing is disabled. You can edit only today's session and submitted entries require attendance edit permission.
                </div>
            @endif

            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full">
                    <thead class="bg-slate-100">
                        <tr>
                            <th class="px-4 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">Roll No</th>
                            <th class="px-4 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">Student Name</th>
                            <th class="px-4 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">Present</th>
                            <th class="px-4 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">Absent</th>
                            <th class="px-4 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">Late</th>
                            <th class="px-4 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">Leave</th>
                            <th class="px-4 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($students as $student)
                            @php
                                $record = $records->get($student->id);
                                $currentStatus = (string) ($record?->status ?? 'present');
                                $rollNo = $rollNumbers->get((int) $student->id) ?: 'N/A';
                            @endphp
                            <tr class="js-row odd:bg-white even:bg-slate-50 hover:bg-slate-100/60 transition-colors"
                                data-student-id="{{ $student->id }}"
                                data-status="{{ $currentStatus }}">
                                <td class="px-4 py-4 text-base font-semibold text-slate-700">{{ $rollNo }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-base font-semibold text-slate-900">{{ $student->full_name }}</p>
                                            <p class="text-xs text-slate-500">Adm: {{ $student->admission_no ?: $student->admission_number ?: 'N/A' }}</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <svg class="js-row-spinner hidden h-4 w-4 animate-spin text-indigo-600" viewBox="0 0 24 24" fill="none">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            <span class="js-row-state text-xs font-medium text-slate-500">
                                                {{ $record?->marked_at ? 'Saved' : 'Pending' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                @foreach (['present', 'absent', 'late', 'leave'] as $statusValue)
                                    <td class="px-4 py-4 text-center">
                                        <button type="button"
                                            data-status="{{ $statusValue }}"
                                            class="js-status-btn inline-flex min-w-[90px] items-center justify-center rounded-full px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-offset-2"
                                            @disabled(! $canEditRoster)>
                                            {{ ucfirst($statusValue) }}
                                        </button>
                                    </td>
                                @endforeach
                                <td class="px-4 py-4">
                                    <input type="text"
                                        class="js-remarks w-full rounded-lg border-slate-300 text-sm focus:border-indigo-400 focus:ring-indigo-300"
                                        value="{{ $record?->remarks ?? '' }}"
                                        placeholder="Optional note..."
                                        @disabled(! $canEditRoster)>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                    No students found for this session.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <a href="{{ route('teacher.attendance.index', ['date' => $attendanceDate]) }}" class="rounded-lg bg-slate-100 px-4 py-2 text-slate-700 hover:bg-slate-200">
                    Back
                </a>

                <form method="POST" action="{{ route('teacher.attendance.submit', $session) }}">
                    @csrf
                    <button
                        class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                        @disabled(! $canSubmitAttendance)>
                        {{ $canSubmitAttendance ? 'Submit Attendance' : 'Submit Disabled' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div id="attendance-toast" class="pointer-events-none fixed right-4 top-4 z-50 hidden rounded-lg px-4 py-3 text-sm font-semibold text-white shadow-lg"></div>

    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const markUrl = @json(route('teacher.attendance.mark', $session));
            const canEditRoster = @json($canEditRoster);
            const rows = document.querySelectorAll('.js-row');

            const statusStyles = {
                present: {
                    active: ['bg-emerald-600', 'text-white', 'ring-emerald-300'],
                    inactive: ['bg-white', 'text-emerald-700', 'border', 'border-emerald-200', 'hover:bg-emerald-50', 'focus:ring-emerald-200'],
                },
                absent: {
                    active: ['bg-red-600', 'text-white', 'ring-red-300'],
                    inactive: ['bg-white', 'text-red-700', 'border', 'border-red-200', 'hover:bg-red-50', 'focus:ring-red-200'],
                },
                late: {
                    active: ['bg-amber-500', 'text-white', 'ring-amber-300'],
                    inactive: ['bg-white', 'text-amber-700', 'border', 'border-amber-200', 'hover:bg-amber-50', 'focus:ring-amber-200'],
                },
                leave: {
                    active: ['bg-sky-600', 'text-white', 'ring-sky-300'],
                    inactive: ['bg-white', 'text-sky-700', 'border', 'border-sky-200', 'hover:bg-sky-50', 'focus:ring-sky-200'],
                },
            };

            const removableClasses = [
                'bg-emerald-600', 'text-white', 'ring-emerald-300', 'bg-white', 'text-emerald-700', 'border', 'border-emerald-200', 'hover:bg-emerald-50', 'focus:ring-emerald-200',
                'bg-red-600', 'text-red-700', 'ring-red-300', 'border-red-200', 'hover:bg-red-50', 'focus:ring-red-200',
                'bg-amber-500', 'text-amber-700', 'ring-amber-300', 'border-amber-200', 'hover:bg-amber-50', 'focus:ring-amber-200',
                'bg-sky-600', 'text-sky-700', 'ring-sky-300', 'border-sky-200', 'hover:bg-sky-50', 'focus:ring-sky-200',
            ];

            function toast(message, type = 'success') {
                const el = document.getElementById('attendance-toast');
                if (!el) return;

                el.textContent = message;
                el.classList.remove('hidden', 'bg-emerald-600', 'bg-red-600');
                el.classList.add(type === 'error' ? 'bg-red-600' : 'bg-emerald-600');

                clearTimeout(window.__attendanceToastTimer);
                window.__attendanceToastTimer = setTimeout(() => {
                    el.classList.add('hidden');
                }, 2200);
            }

            function applyStatusStyles(row, status) {
                row.dataset.status = status;
                row.querySelectorAll('.js-status-btn').forEach((btn) => {
                    btn.classList.remove(...removableClasses);

                    const key = btn.dataset.status;
                    const style = statusStyles[key];
                    const isActive = key === status;
                    btn.classList.add(...(isActive ? style.active : style.inactive));
                    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            }

            function setRowLoading(row, isLoading, message = null) {
                const spinner = row.querySelector('.js-row-spinner');
                const state = row.querySelector('.js-row-state');
                const buttons = row.querySelectorAll('.js-status-btn');
                const remarks = row.querySelector('.js-remarks');

                if (spinner) {
                    spinner.classList.toggle('hidden', !isLoading);
                }

                if (state && message !== null) {
                    state.textContent = message;
                }

                buttons.forEach((btn) => {
                    btn.disabled = !canEditRoster || isLoading;
                });

                if (remarks) {
                    remarks.disabled = !canEditRoster || isLoading;
                }
            }

            rows.forEach((row) => {
                applyStatusStyles(row, row.dataset.status || 'present');

                row.querySelectorAll('.js-status-btn').forEach((button) => {
                    button.addEventListener('click', async () => {
                        if (!canEditRoster) return;

                        const studentId = Number(row.dataset.studentId);
                        const nextStatus = button.dataset.status;
                        const currentStatus = row.dataset.status || 'present';
                        const remarksInput = row.querySelector('.js-remarks');
                        const remarks = remarksInput ? remarksInput.value.trim() : '';

                        if (!studentId || !nextStatus) return;
                        if (nextStatus === currentStatus) {
                            toast('Status unchanged.', 'success');
                            return;
                        }

                        setRowLoading(row, true, 'Saving...');

                        try {
                            const response = await fetch(markUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({
                                    student_id: studentId,
                                    status: nextStatus,
                                    remarks: remarks || null,
                                }),
                            });

                            let payload = {};
                            try {
                                payload = await response.json();
                            } catch (_) {
                                payload = {};
                            }

                            if (!response.ok) {
                                throw new Error(payload?.message || 'Unable to save attendance.');
                            }

                            applyStatusStyles(row, nextStatus);
                            setRowLoading(row, false, 'Saved');
                            toast(payload?.message || 'Attendance saved.');
                        } catch (error) {
                            setRowLoading(row, false, 'Failed');
                            toast(error.message || 'Save failed.', 'error');
                        }
                    });
                });
            });
        })();
    </script>
</x-app-layout>

