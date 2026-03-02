@php
    $user = auth()->user();
    $roleLabel = $user?->getRoleNames()->first() ?? 'user';
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden"
                @click="sidebarOpen = true">
            <span class="sr-only">Open sidebar</span>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        @can('sis.students.view')
            <div class="relative max-w-xl flex-1" data-topbar-student-search data-endpoint="{{ route('sis.global-search.students') }}">
                <form method="GET" action="{{ route('sis.global-search.students') }}" class="w-full" data-search-form>
                    <label for="topbar-student-search" class="sr-only">Search students</label>
                    <input id="topbar-student-search"
                           name="q"
                           type="search"
                           autocomplete="off"
                           placeholder="Search students by name or admission no"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-200"
                           data-search-input>
                </form>

                <div class="absolute left-0 right-0 z-40 mt-2 hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl"
                     data-search-panel>
                    <p class="px-3 py-2 text-xs text-slate-500" data-search-status>Type at least 2 characters.</p>
                    <ul class="max-h-80 overflow-y-auto divide-y divide-slate-100" data-search-results></ul>
                </div>
            </div>
        @endcan

        <div class="ml-auto flex items-center gap-3">
            <div class="hidden text-right sm:block">
                <p class="text-sm font-semibold text-slate-800">{{ $user?->name }}</p>
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ $roleLabel }}</p>
            </div>
            <a href="{{ route('profile.edit') }}"
               class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700">
                    Log out
                </button>
            </form>
        </div>
    </div>
</header>

@can('sis.students.view')
    <script>
    (() => {
        const root = document.querySelector('[data-topbar-student-search]');
        if (!root || root.dataset.bound === '1') {
            return;
        }

        root.dataset.bound = '1';

        const endpoint = root.dataset.endpoint;
        const form = root.querySelector('[data-search-form]');
        const input = root.querySelector('[data-search-input]');
        const panel = root.querySelector('[data-search-panel]');
        const status = root.querySelector('[data-search-status]');
        const results = root.querySelector('[data-search-results]');

        let timer = null;
        let controller = null;

        const showPanel = () => panel.classList.remove('hidden');
        const hidePanel = () => panel.classList.add('hidden');

        const setStatus = (message) => {
            status.textContent = message;
            status.classList.remove('hidden');
        };

        const clearResults = () => {
            results.innerHTML = '';
        };

        const renderRows = (rows) => {
            clearResults();

            if (!rows.length) {
                setStatus('No students found.');
                return;
            }

            status.classList.add('hidden');

            rows.forEach((student) => {
                const li = document.createElement('li');
                const node = student.profile_url ? document.createElement('a') : document.createElement('div');

                node.className = student.profile_url
                    ? 'block px-3 py-2 hover:bg-slate-50'
                    : 'block px-3 py-2';

                if (student.profile_url) {
                    node.href = student.profile_url;
                }

                const title = document.createElement('p');
                title.className = 'text-sm font-medium text-slate-800';
                title.textContent = student.name || 'N/A';

                const meta = document.createElement('p');
                meta.className = 'text-xs text-slate-500';
                meta.textContent = `Adm: ${student.admission_no || 'N/A'}`;

                node.appendChild(title);
                node.appendChild(meta);
                li.appendChild(node);
                results.appendChild(li);
            });
        };

        const search = async (q) => {
            if (controller) {
                controller.abort();
            }

            controller = new AbortController();
            showPanel();
            setStatus('Searching...');
            clearResults();

            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', q);

                const response = await fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error('Failed');
                }

                const payload = await response.json();
                renderRows(Array.isArray(payload.data) ? payload.data : []);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    setStatus('Search failed. Try again.');
                }
            }
        };

        const queueSearch = () => {
            const q = input.value.trim();
            clearTimeout(timer);

            if (q.length < 2) {
                hidePanel();
                clearResults();
                setStatus('Type at least 2 characters.');
                return;
            }

            timer = setTimeout(() => search(q), 220);
        };

        input.addEventListener('input', queueSearch);

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const q = input.value.trim();
            if (q.length < 2) {
                showPanel();
                setStatus('Type at least 2 characters.');
                return;
            }

            search(q);
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target)) {
                hidePanel();
            }
        });
    })();
    </script>
@endcan
