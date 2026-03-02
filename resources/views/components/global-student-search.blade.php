<form method="GET"
      action="{{ route('sis.global-search.students') }}"
      class="relative"
      data-global-student-search
      data-endpoint="{{ route('sis.global-search.students') }}">
    <label for="global-student-search-input" class="sr-only">Search students</label>
    <div class="flex items-center gap-2">
        <input id="global-student-search-input"
               name="q"
               type="search"
               autocomplete="off"
               placeholder="Search by name or admission no"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
               data-search-input>
        <button type="submit"
                class="inline-flex shrink-0 items-center justify-center rounded-lg bg-orange-500 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-white transition hover:bg-orange-600">
            Go
        </button>
    </div>

    <div class="absolute left-0 right-0 z-40 mt-2 hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg"
         data-search-panel>
        <p class="px-3 py-2 text-xs text-slate-500" data-search-state>Type at least 2 characters.</p>
        <ul class="max-h-72 overflow-y-auto divide-y divide-slate-100" data-search-results></ul>
    </div>
</form>

<script>
(() => {
    const forms = document.querySelectorAll('[data-global-student-search]');
    if (!forms.length) {
        return;
    }

    forms.forEach((form) => {
        if (form.dataset.bound === '1') {
            return;
        }

        form.dataset.bound = '1';

        const endpoint = form.dataset.endpoint;
        const input = form.querySelector('[data-search-input]');
        const panel = form.querySelector('[data-search-panel]');
        const state = form.querySelector('[data-search-state]');
        const results = form.querySelector('[data-search-results]');

        let debounceTimer = null;
        let controller = null;

        const resetPanel = (message = 'Type at least 2 characters.') => {
            results.innerHTML = '';
            state.textContent = message;
            state.classList.remove('hidden');
        };

        const closePanel = () => {
            panel.classList.add('hidden');
            resetPanel();
        };

        const openPanel = () => {
            panel.classList.remove('hidden');
        };

        const renderResults = (students) => {
            results.innerHTML = '';

            if (!students.length) {
                state.textContent = 'No students found.';
                state.classList.remove('hidden');
                return;
            }

            state.classList.add('hidden');

            students.forEach((student) => {
                const item = document.createElement('li');
                const content = student.profile_url ? document.createElement('a') : document.createElement('div');
                const classSection = [student.class, student.section].filter(Boolean).join(' / ');

                content.className = student.profile_url
                    ? 'block px-3 py-2 hover:bg-slate-50'
                    : 'block px-3 py-2';

                if (student.profile_url) {
                    content.href = student.profile_url;
                }

                const title = document.createElement('p');
                title.className = 'text-sm font-semibold text-slate-800';
                title.textContent = student.name || 'N/A';

                const meta = document.createElement('p');
                meta.className = 'text-xs text-slate-500';
                meta.textContent = `Adm: ${student.admission_no || 'N/A'}${classSection ? ` | ${classSection}` : ''}`;

                content.appendChild(title);
                content.appendChild(meta);
                item.appendChild(content);
                results.appendChild(item);
            });
        };

        const fetchResults = async (query) => {
            if (controller) {
                controller.abort();
            }

            controller = new AbortController();
            openPanel();
            resetPanel('Searching...');

            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', query);

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error('Unable to search students.');
                }

                const payload = await response.json();
                const studentRows = Array.isArray(payload.data) ? payload.data : [];
                renderResults(studentRows);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    resetPanel('Search failed. Please try again.');
                    openPanel();
                }
            }
        };

        const queueSearch = () => {
            const query = input.value.trim();

            if (query.length < 2) {
                closePanel();
                return;
            }

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetchResults(query);
            }, 250);
        };

        input.addEventListener('input', queueSearch);

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const query = input.value.trim();
            if (query.length < 2) {
                openPanel();
                resetPanel();
                return;
            }

            fetchResults(query);
        });

        document.addEventListener('click', (event) => {
            if (!form.contains(event.target)) {
                closePanel();
            }
        });
    });
})();
</script>
