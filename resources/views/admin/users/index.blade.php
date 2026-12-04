@extends('layouts.portal')
@section('title', 'User management')
@section('subtitle', 'Admins, agents, independent partners and clients')
@section('actions')<a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> New user</a>@endsection

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('role') ? 'active bg-terra' : '' }}" href="{{ route('admin.users.index') }}">All <span class="badge bg-light text-dark">{{ $counts->sum() }}</span></a></li>
    @foreach (\App\Models\User::ROLES as $r)
        <li class="nav-item"><a class="nav-link {{ request('role') === $r ? 'active bg-terra' : '' }}" href="{{ route('admin.users.index', ['role' => $r]) }}">{{ label($r) }}s <span class="badge bg-light text-dark">{{ $counts[$r] ?? 0 }}</span></a></li>
    @endforeach
    <li class="nav-item"><a class="nav-link {{ request('kind') === 'independent' ? 'active bg-terra' : '' }}" href="{{ route('admin.users.index', ['kind' => 'independent']) }}">Independent agents</a></li>
</ul>
<form class="card card-body mb-3">
    <input type="hidden" name="role" value="{{ request('role') }}"><input type="hidden" name="kind" value="{{ request('kind') }}">
    <div class="row g-2">
        <div class="col-md-7"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, email, phone"></div>
        <div class="col-md-3"><select name="status" class="form-select"><option value="">Any status</option>@foreach (['active', 'pending', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>User</th><th>Role</th><th>Phone</th><th>Works under</th><th>Last login</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $u->avatar_url }}" class="avatar-sm" alt=""><div><div class="fw-semibold">{{ $u->name }}</div><div class="small text-muted">{{ $u->email }}</div></div></div></td>
                    <td>
                        <span class="badge bg-terra-light text-terra">{{ label($u->role) }}</span>
                        @if ($u->isSuperAdmin())<span class="badge bg-dark"><i class="bi bi-shield-lock"></i> Super admin</span>@endif
                        @if ($u->isIndependentAgent())<span class="badge bg-warning-subtle text-warning-emphasis">Independent</span>@endif
                        @if ($u->isOperator() && $u->auto_publish)<span class="badge bg-success-subtle text-success-emphasis" title="Listings go live without approval"><i class="bi bi-lightning-charge"></i></span>@endif
                        @if ($u->company_name && $u->isPartner())<div class="small text-muted">{{ $u->company_name }}</div>@endif
                    </td>
                    <td class="small">{{ $u->phone ?? '—' }}</td>
                    <td class="small">{{ $u->partner?->company_name ?? ($u->isIndependentAgent() ? 'Self-employed' : ($u->isAgent() ? 'Terra (in-house)' : '—')) }}</td>
                    <td class="small">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td><x-status :value="$u->status" /></td>
                    <td class="text-end text-nowrap">
                        @php $canManage = ! $u->isAdmin() || $u->id === auth()->id() || auth()->user()->isSuperAdmin(); @endphp
                        @if (auth()->user()->isSuperAdmin() && $u->id !== auth()->id() && ! $u->isSuperAdmin() && $u->status !== 'suspended')
                            <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" class="d-inline" data-confirm="Sign in as {{ $u->name }}? You can switch back at any time.">@csrf<button class="btn btn-sm btn-light" title="Sign in as {{ $u->name }}"><i class="bi bi-incognito"></i></button></form>
                        @endif
                        @if ($u->isOperator())<a href="{{ route('admin.subscriptions.index', ['q' => $u->email]) }}" class="btn btn-sm btn-light" title="Subscriptions"><i class="bi bi-patch-check"></i></a>@endif
                        @if ($canManage)<a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endif
                        @if ($u->id !== auth()->id() && $canManage)
                            <form method="POST" action="{{ route('admin.users.status', $u) }}" class="d-inline">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $u->status === 'suspended' ? 'active' : 'suspended' }}">
                                <button class="btn btn-sm btn-light" title="{{ $u->status === 'suspended' ? 'Reactivate' : 'Suspend' }}"><i class="bi bi-{{ $u->status === 'suspended' ? 'unlock text-success' : 'lock text-warning' }}"></i></button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" data-confirm="Delete {{ $u->name }}? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
