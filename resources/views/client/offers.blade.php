@extends('layouts.portal')
@section('title', 'My offers')
@section('subtitle', 'Offers you have made and responses from agents')

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Property</th><th>Asking</th><th>Your offer</th><th>Payment</th><th>Status</th><th>Agent response</th><th></th></tr></thead>
            <tbody>
            @forelse ($offers as $o)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $o->property->cover_url }}" class="thumb" alt=""><div><a href="{{ route('properties.show', $o->property) }}" class="fw-semibold text-dark">{{ $o->property->title }}</a><div class="small text-muted">{{ $o->created_at->format('d M Y') }}</div></div></div></td>
                    <td class="small">{{ money($o->property->price) }}</td>
                    <td class="fw-semibold">{{ money($o->amount) }}</td>
                    <td class="small">{{ label($o->payment_method) }}</td>
                    <td><x-status :value="$o->status" /></td>
                    <td class="small" style="max-width:220px">
                        @if ($o->status === 'countered')<div class="fw-semibold text-info-emphasis">Counter: {{ money($o->counter_amount) }}</div>@endif
                        {{ $o->response_note }}
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($o->status === 'countered')
                            <form method="POST" action="{{ route('client.offers.accept-counter', $o) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-primary">Accept counter</button></form>
                        @endif
                        @if (in_array($o->status, ['pending', 'countered']))
                            <form method="POST" action="{{ route('client.offers.withdraw', $o) }}" class="d-inline" data-confirm="Withdraw this offer?">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Withdraw</button></form>
                        @endif
                        @if ($o->transaction)<a href="{{ route('client.transactions.show', $o->transaction) }}" class="btn btn-sm btn-outline-primary">Track deal</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="cash-coin" title="No offers yet" text="Found the one? Click “Make an offer” on the property page." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $offers->links() }}</div>
@endsection
