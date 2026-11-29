@extends('layouts.portal')
@section('title', 'Viewing appointments')
@section('subtitle', 'Your scheduled property viewings')

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Property</th><th>Date & time</th><th>Agent</th><th>Status</th><th>Notes</th><th></th></tr></thead>
            <tbody>
            @forelse ($appointments as $a)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $a->property->cover_url }}" class="thumb" alt=""><a href="{{ route('properties.show', $a->property) }}" class="fw-semibold text-dark">{{ $a->property->title }}</a></div></td>
                    <td><div class="fw-semibold">{{ $a->scheduled_at->format('D, d M Y') }}</div><div class="small text-muted">{{ $a->scheduled_at->format('H:i') }}</div></td>
                    <td>{{ $a->agent?->name ?? '—' }}<div class="small text-muted">{{ $a->agent?->phone }}</div></td>
                    <td><x-status :value="$a->status" /></td>
                    <td class="small" style="max-width:240px">{{ $a->agent_notes ?? $a->client_notes }}</td>
                    <td class="text-end">
                        @if (in_array($a->status, ['pending', 'confirmed']))
                            <form method="POST" action="{{ route('client.appointments.cancel', $a) }}" data-confirm="Cancel this viewing?">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="calendar-event" title="No viewings booked" text="Open a property page and click “Book a viewing”." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $appointments->links() }}</div>
@endsection
