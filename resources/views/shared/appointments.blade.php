@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', 'Viewing appointments')
@section('subtitle', 'Confirm, reschedule and complete property viewings')

@section('content')
@include('shared.partials.appointment-tabs')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>When</th><th>Property</th><th>Client</th><th>Client notes</th><th>Status</th><th style="width:330px">Action</th></tr></thead>
            <tbody>
            @forelse ($appointments as $a)
                <tr id="appt-{{ $a->id }}">
                    <td><div class="fw-semibold">{{ $a->scheduled_at->format('D d M') }}</div><div class="small text-muted">{{ $a->scheduled_at->format('H:i') }} · {{ $a->scheduled_at->diffForHumans() }}</div></td>
                    <td class="small"><a href="{{ route('properties.show', $a->property) }}" target="_blank" class="fw-semibold">{{ $a->property->title }}</a><div class="text-muted">{{ $a->property->location_label }}</div></td>
                    <td class="small"><div class="fw-semibold">{{ $a->client->name }}</div><div class="text-muted">{{ $a->client->phone }}</div></td>
                    <td class="small" style="max-width:200px">{{ $a->client_notes ?? '—' }}</td>
                    <td><x-status :value="$a->status" /></td>
                    <td>
                        @if (in_array($a->status, ['pending', 'confirmed']))
                            <form method="POST" action="{{ route($p.'.appointments.update', $a) }}" class="d-flex flex-wrap gap-1">@csrf @method('PATCH')
                                <input type="datetime-local" name="scheduled_at" value="{{ $a->scheduled_at->format('Y-m-d\TH:i') }}" class="form-control form-control-sm" style="width:auto">
                                <input name="agent_notes" class="form-control form-control-sm" placeholder="Note to client" value="{{ $a->agent_notes }}">
                                @if ($a->status === 'pending')<button name="status" value="confirmed" class="btn btn-sm btn-primary">Confirm</button>@else<button name="status" value="confirmed" class="btn btn-sm btn-outline-primary">Reschedule</button>@endif
                                <button name="status" value="completed" class="btn btn-sm btn-outline-success">Done</button>
                                <button name="status" value="cancelled" class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                        @else
                            <span class="small text-muted">{{ $a->agent_notes }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="calendar-event" title="No appointments" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $appointments->links() }}</div>
@endsection
