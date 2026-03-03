@php
    $user = Auth::user();
    $primaryRole = strtolower((string) ($user?->getRoleNames()->first() ?? ($user?->role?->value ?? $user?->role ?? '')));
    $roleLabel = $user?->role instanceof \App\Enums\UserRole ? $user->role->label() : strtoupper((string) $primaryRole);

    $isAdmin = $user?->hasRole('admin') || $primaryRole === 'admin';
    $isPrincipal = $user?->hasRole('principal') || $primaryRole === 'principal';
    $isTeacher = $user?->hasRole('teacher') || $primaryRole === 'teacher';
    $isAccounts = $user?->hasRole('accounts') || $primaryRole === 'accounts';
    $isParent = $user?->hasRole('parent') || $primaryRole === 'parent';

    $menuGroups = [
        [
            'key' => 'core',
            'label' => 'Core',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard'],
            ],
        ],
    ];

    if ($isAdmin) {
        $menuGroups[] = [
            'key' => 'admin',
            'label' => 'Administration',
            'items' => [
                ['label' => 'Users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
                ['label' => 'Students', 'route' => 'admin.students.index', 'active' => 'admin.students.*'],
                ['label' => 'Teachers', 'route' => 'admin.teachers.index', 'active' => 'admin.teachers.*'],
            ],
        ];
    }

    if ($isPrincipal) {
        $menuGroups[] = [
            'key' => 'principal',
            'label' => 'Principal',
            'items' => [
                ['label' => 'Classes', 'route' => 'principal.classes.index', 'active' => 'principal.classes.*'],
                ['label' => 'Exams', 'route' => 'principal.exams.index', 'active' => 'principal.exams.*'],
                ['label' => 'Attendance', 'route' => 'principal.attendance.index', 'active' => 'principal.attendance.*'],
                ['label' => 'Marks', 'route' => 'principal.marks.index', 'active' => 'principal.marks.*'],
                ['label' => 'Lesson Planner', 'route' => 'principal.lesson-planner.index', 'active' => 'principal.lesson-planner.*'],
                ['label' => 'Performance', 'route' => 'principal.performance.index', 'active' => 'principal.performance.*'],
            ],
        ];
    }

    if ($isTeacher) {
        $menuGroups[] = [
            'key' => 'teacher',
            'label' => 'Teacher',
            'items' => [
                ['label' => 'Attendance', 'route' => 'teacher.attendance.index', 'active' => 'teacher.attendance.*'],
                ['label' => 'Marks', 'route' => 'teacher.marks.index', 'active' => 'teacher.marks.*'],
                ['label' => 'Lesson Planner', 'route' => 'teacher.lesson-planner.index', 'active' => 'teacher.lesson-planner.*'],
            ],
        ];
    }

    if ($isAccounts) {
        $menuGroups[] = [
            'key' => 'accounts',
            'label' => 'Accounts',
            'items' => [
                ['label' => 'Fees', 'route' => 'accounts.fees.index', 'active' => 'accounts.fees.*'],
                ['label' => 'Payroll', 'route' => 'accounts.payroll.index', 'active' => 'accounts.payroll.*'],
            ],
        ];
    }

    if ($isParent) {
        $menuGroups[] = [
            'key' => 'portal',
            'label' => 'Student/Parent Portal',
            'items' => [
                ['label' => 'My Student Dashboard', 'route' => 'portal.dashboard', 'active' => 'portal.*'],
            ],
        ];
    }

    $activeGroupKey = match (true) {
        $isPrincipal => 'principal',
        $isTeacher => 'teacher',
        $isAdmin => 'admin',
        $isAccounts => 'accounts',
        $isParent => 'portal',
        default => 'core',
    };

    foreach ($menuGroups as $group) {
        foreach ($group['items'] as $item) {
            if (request()->routeIs($item['active'])) {
                $activeGroupKey = $group['key'];
                break 2;
            }
        }
    }
@endphp

<aside class="sms-sidebar" :class="{ 'sms-sidebar-open': sidebarOpen }" x-data="{ openTab: '{{ $activeGroupKey }}' }">
    <div class="sms-sidebar-brand-row">
        <a href="{{ route('dashboard') }}" class="sms-sidebar-brand">
            <span class="sms-brand-mark">SMS</span>
            <span class="sms-brand-copy">School Manager</span>
        </a>

        <button type="button" class="sms-sidebar-mobile-close" @click="sidebarOpen = false" aria-label="Close menu">
            &times;
        </button>
    </div>

    <div class="sms-user-block">
        <p class="sms-user-name">{{ $user?->name }}</p>
        <p class="sms-user-role">{{ $roleLabel }}</p>
    </div>

    @can('sis.students.view')
        <div class="px-4 pb-4">
            <x-global-student-search />
        </div>
    @endcan

    <nav class="sms-side-nav">
        @foreach ($menuGroups as $group)
            @php
                $groupActive = false;

                foreach ($group['items'] as $item) {
                    if (request()->routeIs($item['active'])) {
                        $groupActive = true;
                        break;
                    }
                }
            @endphp

            <div class="sms-side-group">
                <button type="button"
                        class="sms-side-group-toggle {{ $groupActive ? 'is-active' : '' }}"
                        @click="openTab = openTab === '{{ $group['key'] }}' ? '' : '{{ $group['key'] }}'"
                        :aria-expanded="openTab === '{{ $group['key'] }}'">
                    <span class="sms-side-group-label">{{ $group['label'] }}</span>
                    <span class="sms-side-group-arrow" :class="{ 'is-open': openTab === '{{ $group['key'] }}' }">&#9662;</span>
                </button>

                <div class="sms-side-group-panel" x-show="openTab === '{{ $group['key'] }}'" x-transition.duration.150ms>
                    @foreach ($group['items'] as $item)
                        <a href="{{ route($item['route']) }}"
                           class="sms-side-link {{ request()->routeIs($item['active']) ? 'is-active' : '' }}"
                           @click="if (window.innerWidth < 1024) { sidebarOpen = false; }">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="sms-sidebar-footer">
        <a href="{{ route('profile.edit') }}" class="sms-side-footer-link {{ request()->routeIs('profile.edit') ? 'is-active' : '' }}">
            Profile
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sms-side-footer-link sms-side-logout-btn">
                Log Out
            </button>
        </form>
    </div>
</aside>

