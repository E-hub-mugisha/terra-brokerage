@extends('layouts.portal')
@section('title', 'Client referrals')
@section('subtitle', 'Refer clients to Terra\'s in-house team and earn '.$rate.'% of the commission when they close')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="stat-card"><div class="icon bg-success-subtle text-success"><i class="bi bi-gift"></i></div><div><div class="label">Referral earnings</div><div class="value">{{ money($earned) }}</div></div></div></div>
        <div class="card">
            <div class="card-header"><i class="bi bi-share me-1"></i> Refer a client</div>
            <div class="card-body">
                <form method="POST" action="{{ route('partner.referrals.store') }}" class="row g-2">@csrf
                    <div class="col-12"><label class="form-label small">Client name *</label><input name="name" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small">Phone *</label><input name="phone" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small">Email</label><input type="email" name="email" class="form-control"></div>
                    <div class="col-6"><label class="form-label small">Wants to</label><select name="interest" class="form-select">@foreach (['buy', 'rent', 'sell', 'invest'] as $v)<option value="{{ $v }}">{{ label($v) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label small">Type</label><select name="property_type" class="form-select"><option value="">Any</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}">{{ label($t) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label small">Location</label><input name="preferred_location" class="form-control"></div>
                    <div class="col-6"><label class="form-label small">Budget (RWF)</label><input type="number" name="budget" class="form-control"></div>
                    <div class="col-12"><label class="form-label small">Notes</label><textarea name="notes" rows="3" class="form-control"></textarea></div>
                    <div class="col-12 d-grid"><button class="btn btn-primary">Send referral</button></div>
                </form>
                <div class="form-text">Tip: include the client's email — when they register on Terra, the referral links automatically.</div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">My referrals</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Client</th><th>Interest</th><th>Handled by</th><th>Sent</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($referrals as $r)
                        <tr>
                            <td><div class="fw-semibold">{{ $r->name }}</div><div class="small text-muted">{{ $r->phone }} {{ $r->client ? '· registered' : '' }}</div></td>
                            <td class="small">{{ label($r->interest) }} {{ $r->property_type ? '· '.label($r->property_type) : '' }}<div class="text-muted">{{ $r->budget ? short_money($r->budget) : '' }} {{ $r->preferred_location }}</div></td>
                            <td class="small">{{ $r->assignee?->name ?? 'Awaiting assignment' }}</td>
                            <td class="small">{{ $r->created_at->format('d M Y') }}</td>
                            <td><x-status :value="$r->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="share" title="No referrals yet" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $referrals->links() }}</div>
    </div>
</div>
@endsection
