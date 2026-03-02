@php
    $status = strtolower((string) ($student->status ?? 'inactive'));
    $statusLabel = $status === 'active' ? 'Active' : 'Inactive';
    $statusClass = $status === 'active'
        ? 'bg-green-100 text-green-700'
        : 'bg-gray-100 text-gray-700';

    $studentInitials = collect(explode(' ', trim((string) $student->full_name)))
        ->filter()
        ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->implode('');

    $classSection = trim(implode(' ', array_filter([
        $student->schoolClass?->name,
        $student->schoolClass?->section,
    ]))) ?: 'N/A';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Student Profile
            </h2>
            <a href="{{ url()->previous() }}" class="inline-flex items-center px-3 py-2 bg-gray-700 text-white rounded-md text-sm">
                Back
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-5">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <div class="h-16 w-16 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg font-semibold">
                            {{ $studentInitials ?: 'ST' }}
                        </div>
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xl font-semibold text-gray-900">{{ $student->full_name }}</h3>
                                <span class="inline-flex px-2 py-1 rounded text-xs font-medium {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-600">
                                Admission No: <span class="font-medium text-gray-900">{{ $student->admission_no ?: $student->admission_number }}</span>
                            </p>
                            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                                <p>
                                    Class/Section:
                                    <span class="font-medium text-gray-900">{{ $classSection }}</span>
                                </p>
                                <p>
                                    Roll No:
                                    <span class="font-medium text-gray-900">{{ $currentEnrollment?->roll_no ?: 'N/A' }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($quickActions['canEdit'] && $quickActions['editUrl'])
                            <a href="{{ $quickActions['editUrl'] }}" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">
                                Edit Profile
                            </a>
                        @endif
                        @if ($quickActions['canManageEnrollment'])
                            <button type="button" data-open-tab="enrollment" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                                Promote/Change Section
                            </button>
                        @endif
                        @if ($quickActions['canUploadDocument'])
                            <button type="button" data-open-tab="documents" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                                Upload Document
                            </button>
                        @endif
                        @if ($quickActions['canAddNote'])
                            <button type="button" data-open-tab="notes" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                                Add Note
                            </button>
                        @endif
                        @if ($quickActions['canAddDiscipline'])
                            <button type="button" data-open-tab="discipline" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                                Add Discipline
                            </button>
                        @endif
                        @if ($quickActions['canAddAchievement'])
                            <button type="button" data-open-tab="achievements" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                                Add Achievement
                            </button>
                        @endif
                        @if ($quickActions['canExportProfile'] && $quickActions['profilePdfUrl'])
                            <a href="{{ $quickActions['profilePdfUrl'] }}" target="_blank" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-emerald-600 text-white">
                                Save PDF
                            </a>
                            <button type="button" onclick="window.print()" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-slate-100 text-slate-700">
                                Print
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-4">
                <div class="flex flex-wrap gap-2" id="profile-tabs">
                    <button type="button" data-tab="overview" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-indigo-600 text-white">Overview</button>
                    <button type="button" data-tab="guardians" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Guardians & Contacts</button>
                    <button type="button" data-tab="enrollment" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Enrollment</button>
                    <button type="button" data-tab="attendance" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Attendance</button>
                    <button type="button" data-tab="marks" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Marks</button>
                    <button type="button" data-tab="fees" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Fees</button>
                    <button type="button" data-tab="medical" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Medical</button>
                    <button type="button" data-tab="discipline" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Discipline</button>
                    <button type="button" data-tab="achievements" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Achievements</button>
                    <button type="button" data-tab="documents" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Documents</button>
                    <button type="button" data-tab="notes" class="sis-tab-btn px-3 py-2 rounded-md text-sm font-medium bg-gray-100 text-gray-700">Notes</button>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-6 min-h-[260px]" id="tab-content">
                <div class="text-sm text-gray-500">Loading...</div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const tabButtons = Array.from(document.querySelectorAll('.sis-tab-btn'));
            const quickActionButtons = Array.from(document.querySelectorAll('[data-open-tab]'));
            const contentEl = document.getElementById('tab-content');
            const endpoints = @json($tabEndpoints);
            const availableTabs = new Set(Object.keys(endpoints));

            let currentTab = 'overview';
            let requestCounter = 0;

            function normalizeTab(tabKey) {
                return availableTabs.has(tabKey) ? tabKey : 'overview';
            }

            function setActiveTab(tabKey) {
                tabButtons.forEach((btn) => {
                    const isActive = btn.dataset.tab === tabKey;
                    btn.classList.toggle('bg-indigo-600', isActive);
                    btn.classList.toggle('text-white', isActive);
                    btn.classList.toggle('bg-gray-100', !isActive);
                    btn.classList.toggle('text-gray-700', !isActive);
                });
            }

            function renderLoading() {
                contentEl.innerHTML = `
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <span class="inline-block h-4 w-4 rounded-full border-2 border-gray-300 border-t-indigo-600 animate-spin"></span>
                        <span>Loading tab content...</span>
                    </div>
                `;
            }

            async function loadTab(tabKey) {
                const normalizedTab = normalizeTab(tabKey);
                currentTab = normalizedTab;
                setActiveTab(normalizedTab);

                const endpoint = endpoints[normalizedTab];
                if (!endpoint) {
                    contentEl.innerHTML = `<div class="text-sm text-red-600">Tab endpoint is not configured.</div>`;
                    return;
                }

                renderLoading();
                const requestId = ++requestCounter;

                try {
                    const response = await fetch(endpoint, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html'
                        }
                    });

                    if (requestId !== requestCounter) {
                        return;
                    }

                    if (!response.ok) {
                        throw new Error(`Request failed (${response.status})`);
                    }

                    const html = await response.text();
                    contentEl.innerHTML = html;
                    window.location.hash = normalizedTab;
                } catch (error) {
                    contentEl.innerHTML = `
                        <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            Failed to load tab content. ${error.message || ''}
                        </div>
                    `;
                }
            }

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const tabKey = btn.dataset.tab;
                    if (!tabKey || tabKey === currentTab) {
                        return;
                    }
                    loadTab(tabKey);
                });
            });

            quickActionButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const tabKey = btn.dataset.openTab;
                    if (!tabKey) {
                        return;
                    }
                    loadTab(tabKey);
                });
            });

            const initialTab = normalizeTab((window.location.hash || '').replace('#', ''));
            loadTab(initialTab);
        })();
    </script>
</x-app-layout>
