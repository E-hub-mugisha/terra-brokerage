@extends('layouts.portal')
@section('title', $owner->full_name)
@section('subtitle', 'Owner of '.$owner->properties->count().' listing(s) · in CRM since '.$owner->created_at->format('M Y').($owner->creator ? ' · added by '.$owner->creator->name : ''))
@section('actions')
    <a href="{{ route('admin.owners.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> CRM</a>
    <a href="{{ route('admin.owners.edit', $owner) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    <form method="POST" action="{{ route('admin.owners.destroy', $owner) }}" data-confirm="Delete {{ $owner->full_name }} from the CRM?">@csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm" @disabled($owner->properties->isNotEmpty()) title="{{ $owner->properties->isNotEmpty() ? 'Has listings: delete or reassign them first' : 'Delete owner' }}"><i class="bi bi-trash"></i> Delete</button>
    </form>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        @include('admin.owners.card')
        <div class="card mb-4">
            <div class="card-header">Log a contact</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.owners.contacted', $owner) }}">@csrf @method('PATCH')
                    <textarea name="note" rows="3" class="form-control mb-2" placeholder="What did you discuss? (added to notes with today's date)"></textarea>
                    <button class="btn btn-outline-primary w-100 btn-sm"><i class="bi bi-telephone-outbound"></i> Mark as contacted today</button>
                </form>
            </div>
        </div>
        @if ($owner->bank_name || $owner->bank_account)
            <div class="card"><div class="card-header">Payout details</div><div class="card-body small">{{ $owner->bank_name }}<br>{{ $owner->bank_account }}</div></div>
        @endif
    </div>
    <div class="col-lg-8">
        <div class="row g-3 mb-4">
            <div class="col-4"><x-stat label="Listings" :value="$owner->properties->count()" icon="buildings" /></div>
            <div class="col-4"><x-stat label="Portfolio value" :value="short_money($owner->properties->sum('price'))" icon="cash" color="warning" /></div>
            <div class="col-4"><x-stat label="Sold / rented" :value="$owner->properties->whereIn('status', ['sold', 'rented'])->count()" icon="check2-circle" color="info" /></div>
        </div>
        <div class="card mb-4">
            <div class="card-header">All listings by this owner</div>
            <div class="list-group list-group-flush">
                @forelse ($owner->properties as $p)
                    <div class="list-group-item">
                        <div class="d-flex gap-3 align-items-center">
                            <img src="{{ $p->cover_url }}" class="rounded" style="width:90px;height:66px;object-fit:cover" alt="">
                            <div class="flex-grow-1">
                                <a href="{{ route('admin.properties.show', $p) }}" class="fw-semibold text-dark">{{ $p->title }}</a>
                                <div class="small text-muted">{{ $p->reference }} · {{ label($p->type) }} for {{ $p->purpose }} · {{ $p->location_label }}</div>
                                <div class="small">Agent: {{ $p->agent?->name ?? '—' }} · {{ $p->partner?->company_name ?? 'Terra' }} · listed {{ $p->created_at->format('d M Y') }}</div>
                            </div>
                            <div class="text-end"><div class="fw-bold text-terra">{{ $p->price_label }}</div><x-status :value="$p->status" /></div>
                        </div>
                        @foreach ($p->transactions as $t)
                            <div class="small mt-2 ps-5"><i class="bi bi-arrow-return-right"></i> <a href="{{ route('admin.transactions.show', $t) }}">{{ $t->reference }}</a> · {{ money($t->amount) }} with {{ $t->client?->name }} · <x-status :value="$t->status" /></div>
                        @endforeach
                    </div>
                @empty
                    <x-empty icon="buildings" title="No listings yet" />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
