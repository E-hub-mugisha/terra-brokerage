@extends('layouts.portal')
@section('title', 'My inquiries')
@section('subtitle', 'Questions you have sent about properties and services')

@section('content')
<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($inquiries as $i)
            <div class="list-group-item p-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">{{ $i->subject ?? 'Inquiry' }}</div>
                        <div class="small text-muted">
                            @if ($i->property)<a href="{{ route('properties.show', $i->property) }}">{{ $i->property->reference }}</a> · @endif
                            Sent {{ $i->created_at->diffForHumans() }} @if ($i->assignee) · Handled by {{ $i->assignee->name }} @endif
                        </div>
                    </div>
                    <x-status :value="$i->status" />
                </div>
                <div class="small mt-2 p-2 bg-surface rounded">{{ $i->message }}</div>
                @if ($i->response)
                    <div class="small mt-2 p-2 rounded bg-terra-light"><strong><i class="bi bi-reply me-1"></i>Response ({{ $i->responded_at?->format('d M Y') }}):</strong> {{ $i->response }}</div>
                @endif
            </div>
        @empty
            <x-empty icon="chat-dots" title="No inquiries yet" text="Use the inquiry form on any property page to ask the agent a question." />
        @endforelse
    </div>
</div>
<div class="mt-3">{{ $inquiries->links() }}</div>
@endsection
