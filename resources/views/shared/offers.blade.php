@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', 'Offers')
@section('subtitle', 'Accept, counter or reject client offers — accepting opens a transaction')

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Property</th><th>Client</th><th>Asking</th><th>Offer</th><th>Payment</th><th>Status</th><th style="width:300px">Respond</th></tr></thead>
            <tbody>
            @forelse ($offers as $o)
                @php $diff = $o->property->price > 0 ? round(($o->amount - $o->property->price) / $o->property->price * 100, 1) : 0; @endphp
                <tr>
                    <td class="small"><div class="fw-semibold">{{ $o->property->title }}</div><div class="text-muted">{{ $o->property->reference }} · {{ $o->created_at->diffForHumans() }}</div></td>
                    <td class="small"><div class="fw-semibold">{{ $o->client->name }}</div><div class="text-muted">{{ $o->client->phone }}</div></td>
                    <td class="small">{{ money($o->property->price) }}</td>
                    <td><div class="fw-semibold">{{ money($o->amount) }}</div><div class="small {{ $diff < 0 ? 'text-danger' : 'text-success' }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}%</div>@if ($o->message)<div class="small text-muted fst-italic">“{{ \Illuminate\Support\Str::limit($o->message, 60) }}”</div>@endif</td>
                    <td class="small">{{ label($o->payment_method) }}</td>
                    <td><x-status :value="$o->status" />@if ($o->status === 'countered')<div class="small">Counter: {{ money($o->counter_amount) }}</div>@endif</td>
                    <td>
                        @if ($o->status === 'pending')
                            <form method="POST" action="{{ route($p.'.offers.respond', $o) }}" class="d-grid gap-1">@csrf @method('PATCH')
                                <input name="response_note" class="form-control form-control-sm" placeholder="Note to client (optional)">
                                <div class="input-group input-group-sm"><input type="number" name="counter_amount" class="form-control" placeholder="Counter amount"><button name="action" value="counter" class="btn btn-outline-info">Counter</button></div>
                                <div class="d-flex gap-1"><button name="action" value="accept" class="btn btn-sm btn-primary flex-fill" onclick="return confirm('Accept this offer and open a transaction?')">Accept</button><button name="action" value="reject" class="btn btn-sm btn-outline-danger flex-fill">Reject</button></div>
                            </form>
                        @elseif ($o->transaction)
                            <a href="{{ route($p.'.transactions.show', $o->transaction) }}" class="btn btn-sm btn-outline-primary">View transaction</a>
                        @else
                            <span class="small text-muted">{{ $o->response_note ?? 'Awaiting client' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="cash-coin" title="No offers yet" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $offers->links() }}</div>
@endsection
