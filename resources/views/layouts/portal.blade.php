@php
    $user = auth()->user();
    $menus = [
        'client' => [
            'room' => 'Client Portal',
            'items' => [
                ['Overview', null, null],
                ['Dashboard', 'client.dashboard', 'speedometer2'],
                ['Messages', 'messages.index', 'chat-left-text'],
                ['My Profile', 'client.profile', 'person-badge'],
                ['Property Search', null, null],
                ['Browse Properties', 'properties.index', 'search'],
                ['Saved Properties', 'client.saved', 'heart'],
                ['Saved Searches', 'client.searches', 'bookmark-star'],
                ['Compare', 'compare.index', 'layout-three-columns'],
                ['My Activity', null, null],
                ['Inquiries', 'client.inquiries', 'chat-dots'],
                ['Viewing Appointments', 'client.appointments', 'calendar-event'],
                ['Offers', 'client.offers', 'cash-coin'],
                ['Transaction Tracking', 'client.transactions', 'arrow-left-right'],
            ],
        ],
        'agent' => [
            'room' => $user->isSubcontractor() ? 'Agents Room · '.$user->partner?->company_name : ($user->isIndependentAgent() ? 'Independent Agent Room' : 'Agents Room'),
            'items' => [
                ['Overview', null, null],
                ['Dashboard', 'agent.dashboard', 'speedometer2'],
                ['Performance', 'agent.performance', 'graph-up-arrow'],
                ['Messages', 'messages.index', 'chat-left-text'],
                ['Subscription', 'agent.subscription', 'patch-check', $user->isIndependentAgent()],
                ['Sales', null, null],
                ['Pipeline Board', 'crm.board', 'kanban'],
                ['Leads', 'agent.leads.index', 'funnel'],
                ['Clients', 'agent.clients.index', 'people'],
                ['Appointments', 'agent.appointments.index', 'calendar-event'],
                ['Offers', 'agent.offers.index', 'cash-coin'],
                ['Listings', null, null],
                ['Properties', 'agent.properties.index', 'buildings'],
                ['Money', null, null],
                ['Transactions', 'agent.transactions.index', 'arrow-left-right'],
                ['Commissions', 'agent.commissions', 'wallet2'],
            ],
        ],
        'partner' => [
            'room' => 'Independent Partners Room',
            'items' => [
                ['Overview', null, null],
                ['Dashboard', 'partner.dashboard', 'speedometer2'],
                ['Performance', 'partner.performance', 'graph-up-arrow'],
                ['Messages', 'messages.index', 'chat-left-text'],
                ['Subscription', 'partner.subscription', 'patch-check'],
                ['Sales', null, null],
                ['Pipeline Board', 'crm.board', 'kanban'],
                ['Lead Tracking', 'partner.leads.index', 'funnel'],
                ['Client Referrals', 'partner.referrals.index', 'share'],
                ['Viewings', 'partner.appointments.index', 'calendar-event'],
                ['Offers', 'partner.offers.index', 'cash-coin'],
                ['My Business', null, null],
                ['Property Submissions', 'partner.properties.index', 'house-add'],
                ['Subcontractors', 'partner.subcontractors.index', 'person-workspace'],
                ['Money', null, null],
                ['Transactions', 'partner.transactions.index', 'arrow-left-right'],
                ['Partnership Commissions', 'partner.commissions', 'wallet2'],
            ],
        ],
        'admin' => [
            'room' => $user->isSuperAdmin() ? 'Super Admin' : 'Admin Dashboard',
            'items' => [
                ['Overview', null, null],
                ['Dashboard', 'admin.dashboard', 'speedometer2'],
                ['Reports', 'admin.reports', 'bar-chart-line'],
                ['Management', null, null],
                ['Users', 'admin.users.index', 'people'],
                ['Independent Partners', 'admin.partners.index', 'diagram-3'],
                ['Property Approvals', 'admin.approvals', 'check2-square'],
                ['All Properties', 'admin.properties.index', 'buildings'],
                ['CRM · Owners', 'admin.owners.index', 'person-vcard'],
                ['Sales Pipeline', null, null],
                ['Pipeline Board', 'crm.board', 'kanban'],
                ['Leads & Assignment', 'admin.leads.index', 'funnel'],
                ['Inquiries', 'admin.inquiries.index', 'chat-dots'],
                ['Transactions', 'admin.transactions.index', 'arrow-left-right'],
                ['Finance', null, null],
                ['Financial Management', 'admin.finance', 'cash-stack'],
                ['Subscriptions', 'admin.subscriptions.index', 'patch-check'],
                ['Subscription Plans', 'admin.plans.index', 'layers', $user->isSuperAdmin()],
                ['System', null, null, $user->isSuperAdmin()],
                ['System Settings', 'admin.settings', 'gear', $user->isSuperAdmin()],
                ['Database & Backups', 'admin.database', 'database-gear', $user->isSuperAdmin()],
            ],
        ],
    ][$user->role ?? 'client'];
    // 4th item element: optional visibility condition (e.g. super admin only).
    $menus['items'] = array_values(array_filter($menus['items'], fn ($i) => $i[3] ?? true));
    $impersonating = session()->has('impersonator_id');

    $badges = [];
    if ($user->isAdmin()) {
        $badges['admin.approvals'] = \App\Models\Property::where('status', 'pending')->count();
        $badges['admin.inquiries.index'] = \App\Models\Inquiry::where('status', 'new')->count();
        $badges['admin.leads.index'] = \App\Models\Lead::whereNull('assigned_to')->whereNull('partner_id')->count();
        $badges['admin.subscriptions.index'] = \App\Models\Subscription::where('status', 'pending')->count();
        $badges['admin.partners.index'] = \App\Models\User::role('partner')->where('status', 'pending')->count();
    } elseif ($user->isPartner()) {
        $badges['partner.appointments.index'] = $user->agentAppointments()->where('status', 'pending')->count();
        $badges['partner.offers.index'] = $user->agentOffers()->where('status', 'pending')->count();
        $badges['partner.leads.index'] = \App\Models\Lead::where('partner_id', $user->id)->whereNull('assigned_to')->count();
    } elseif ($user->isAgent()) {
        $badges['agent.appointments.index'] = $user->agentAppointments()->where('status', 'pending')->count();
        $badges['agent.offers.index'] = $user->agentOffers()->where('status', 'pending')->count();
        $badges['agent.leads.index'] = $user->assignedLeads()->where('status', 'new')->count();
    } else {
        $badges['client.offers'] = $user->clientOffers()->where('status', 'countered')->count();
        $badges['compare.index'] = count(\App\Http\Controllers\Site\CompareController::ids());
    }
    if (! $user->isAdmin()) {
        $badges['messages.index'] = $user->unreadMessagesCount();
    }

    $roomIcon = ['client' => 'house-heart', 'agent' => 'briefcase', 'partner' => 'diagram-3', 'admin' => 'shield-check'][$user->role ?? 'client'] ?? 'door-open';
    $unreadCount = $user->unreadNotifications()->count();
    $recentNotifications = $user->notifications()->take(6)->get();
    $navIndex = collect($menus['items'])->filter(fn ($i) => $i[1])
        ->map(fn ($i) => ['title' => $i[0], 'icon' => $i[2], 'url' => route($i[1]), 'meta' => 'Go to page'])->values();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', 'Dashboard') · {{ $menus['room'] }} · Terra</title>
    @include('partials.head')
    @stack('head')
</head>
<body class="portal">
<aside class="sidebar" id="portalSidebar">
    <a href="{{ route('home') }}" class="brand" aria-label="Terra Brokerage home"><x-logo variant="light" :size="34" /></a>
    <div class="room-card">
        <span class="ico"><i class="bi bi-{{ $roomIcon }}"></i></span>
        <div class="min-w-0"><div class="k">Workspace</div><div class="v text-truncate">{{ $menus['room'] }}</div></div>
    </div>
    <nav class="sidebar-scroll nav flex-column" aria-label="Main">
        @foreach ($menus['items'] as [$label, $route, $icon])
            @if (! $route)
                <div class="menu-heading">{{ $label }}</div>
            @else
                @php $base = \Illuminate\Support\Str::beforeLast($route, '.'); $isIndex = str_ends_with($route, '.index'); $active = request()->routeIs($route) || ($isIndex && request()->routeIs($base.'.*')); @endphp
                <a href="{{ route($route) }}" class="nav-link @if($active) active @endif" @if($active) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}"></i> <span class="text-truncate">{{ $label }}</span>
                    @if (! empty($badges[$route]))<span class="badge rounded-pill">{{ $badges[$route] }}</span>@endif
                </a>
            @endif
        @endforeach
    </nav>
    <div class="sidebar-foot">
        <a href="{{ route('home') }}"><i class="bi bi-globe2"></i> Public website</a>
        <a href="{{ route('profile.edit') }}"><i class="bi bi-gear"></i> Account settings</a>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-toggle></div>

<div class="portal-main">
    @if ($impersonating)
        <div class="alert alert-warning rounded-0 mb-0 py-2 d-flex align-items-center gap-2 small">
            <i class="bi bi-incognito fs-5"></i>
            <span class="me-auto">You are signed in as <strong>{{ $user->name }}</strong> ({{ label($user->role) }}). Everything you do is done as this user.</span>
            <form method="POST" action="{{ route('impersonate.leave') }}">@csrf<button class="btn btn-sm btn-dark"><i class="bi bi-box-arrow-left"></i> Back to super admin</button></form>
        </div>
    @endif
    <header class="topbar d-flex align-items-center gap-2">
        <button class="btn btn-light icon-btn d-lg-none" data-sidebar-toggle aria-label="Open menu" aria-controls="portalSidebar"><i class="bi bi-list fs-5"></i></button>
        <button type="button" class="cmdk-trigger" data-cmdk-open aria-label="Search (Ctrl+K)">
            <i class="bi bi-search"></i>
            <span class="d-none d-sm-inline">Search {{ $user->isClient() ? 'properties, deals…' : 'leads, listings, deals…' }}</span>
            <kbd class="d-none d-md-inline">Ctrl K</kbd>
        </button>
        <div class="ms-auto d-flex align-items-center gap-2">
            @if (! $user->isAdmin())
                <a href="{{ route('messages.index') }}" class="btn btn-light icon-btn" aria-label="Messages" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Messages">
                    <i class="bi bi-chat-left-text"></i>
                    @if (! empty($badges['messages.index']))<span class="count">{{ $badges['messages.index'] }}</span>@endif
                </a>
            @endif
            <div class="dropdown">
                <button class="btn btn-light icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" aria-expanded="false">
                    <i class="bi bi-bell"></i>
                    @if ($unreadCount)<span class="count">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <span class="fw-semibold text-navy">Notifications</span>
                        @if ($unreadCount)
                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-link btn-sm p-0">Mark all read</button></form>
                        @endif
                    </div>
                    <div class="notif-list">
                        @forelse ($recentNotifications as $n)
                            @include('partials.notification-item', ['n' => $n, 'compact' => true])
                        @empty
                            <div class="px-3 py-4 text-center small text-muted"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>No notifications yet</div>
                        @endforelse
                    </div>
                    @php $tasks = collect($badges)->except(['messages.index', 'compare.index'])->filter(); @endphp
                    @if ($tasks->isNotEmpty())
                        <div class="px-3 pt-2 pb-1 small text-muted text-uppercase fw-semibold" style="font-size:.65rem;letter-spacing:.1em">Waiting on you</div>
                        <div class="d-flex flex-wrap gap-1 px-3 pb-2">
                            @foreach ($tasks as $route => $count)
                                @php $item = collect($menus['items'])->firstWhere(1, $route); @endphp
                                <a href="{{ route($route) }}" class="task-chip"><i class="bi bi-{{ $item[2] ?? 'dot' }}"></i>{{ $item[0] ?? label($route) }} <b>{{ $count }}</b></a>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('notifications.index') }}" class="d-block text-center small fw-semibold py-2 border-top text-decoration-none">View all notifications</a>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn btn-light user-btn d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{ $user->avatar_url }}" class="avatar-sm" style="width:30px;height:30px" alt="">
                    <span class="d-none d-md-flex flex-column text-start lh-sm">
                        <span class="small fw-semibold text-navy">{{ $user->name }}</span>
                        <span class="text-muted" style="font-size:.7rem">{{ label($user->role) }}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width:240px">
                    <li><div class="dropdown-header"><div class="fw-semibold text-navy">{{ $user->name }}</div><div class="text-truncate">{{ $user->email }}</div></div></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2 me-2"></i>Dashboard</a></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Account settings</a></li>
                    <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-globe2 me-2"></i>Public website</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="page-head d-flex flex-wrap align-items-end gap-3">
        <div class="me-auto min-w-0">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ $menus['room'] }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">@yield('title', 'Dashboard')</li>
                </ol>
            </nav>
            <h1>@yield('title', 'Dashboard')</h1>
            @hasSection('subtitle')<div class="sub">@yield('subtitle')</div>@endif
        </div>
        @hasSection('actions')<div class="d-flex flex-wrap gap-2">@yield('actions')</div>@endif
    </div>

    <main class="portal-content">
        @include('partials.flash')
        @yield('content')
    </main>
    <footer class="portal-footer d-flex justify-content-between flex-wrap gap-2">
        <span>&copy; {{ date('Y') }} Terra Brokerage Platform</span>
        <span>Press <kbd>Ctrl</kbd> + <kbd>K</kbd> to search anywhere</span>
    </footer>
</div>

{{-- ⌘K command palette --}}
<div class="cmdk" id="cmdk" hidden data-search-url="{{ route('search') }}">
    <div class="cmdk-backdrop" data-cmdk-close></div>
    <div class="cmdk-panel" role="dialog" aria-modal="true" aria-label="Search">
        <div class="cmdk-input">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search or jump to…" autocomplete="off" spellcheck="false" aria-label="Search">
            <kbd data-cmdk-close>Esc</kbd>
        </div>
        <div class="cmdk-results" role="listbox"></div>
        <div class="cmdk-foot"><span><kbd>↑</kbd><kbd>↓</kbd> navigate</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span></div>
    </div>
    <script type="application/json" id="cmdk-nav">@json($navIndex)</script>
</div>
@stack('scripts')
</body>
</html>
