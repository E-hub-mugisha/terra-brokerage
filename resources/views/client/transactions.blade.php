@extends('layouts.portal')
@section('title', 'Transaction tracking')
@section('subtitle', 'Follow every deal from offer acceptance to handover')

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Reference</th><th>Property</th><th>Type</th><th>Amount</th><th>Agent</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="fw-semibold">{{ $t->reference }}</td>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $t->property->cover_url }}" class="thumb" alt="">{{ $t->property->title }}</div></td>
                    <td>{{ label($t->type) }}</td>
                    <td class="fw-semibold">{{ money($t->amount) }}</td>
                    <td>{{ $t->agent?->name }}</td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="text-end"><a href="{{ route('client.transactions.show', $t) }}" class="btn btn-sm btn-outline-primary">Track</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="arrow-left-right" title="No transactions yet" text="Once an offer is accepted, your agent opens a transaction you can follow here." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
