@extends('layouts.portal')
@section('title', 'Clients')
@section('subtitle', 'Buyers and tenants you are working with')

@section('content')
<form class="card card-body mb-3"><div class="row g-2"><div class="col-md-10"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, email, phone"></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Search</button></div></div></form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Client</th><th>Looking for</th><th>Budget</th><th>Viewings</th><th>Offers</th><th>Deals</th><th></th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $c->avatar_url }}" class="avatar-sm" alt=""><div><div class="fw-semibold">{{ $c->name }}</div><div class="small text-muted">{{ $c->phone }} · {{ $c->email }}</div></div></div></td>
                    <td class="small">{{ label($c->clientProfile?->purpose) }} {{ $c->clientProfile?->preferred_type ? '· '.label($c->clientProfile->preferred_type) : '' }}<div class="text-muted">{{ $c->clientProfile?->preferred_location }}</div></td>
                    <td class="small">{{ $c->clientProfile?->budget_max ? 'up to '.short_money($c->clientProfile->budget_max) : '—' }}</td>
                    <td>{{ $c->viewings }}</td><td>{{ $c->offers }}</td><td>{{ $c->deals }}</td>
                    <td class="text-end"><a href="{{ route('agent.clients.show', $c) }}" class="btn btn-sm btn-outline-primary">Profile</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="people" title="No clients yet" text="Clients appear here once they inquire, book a viewing or make an offer on your listings." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $clients->links() }}</div>
@endsection
