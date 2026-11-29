@extends('layouts.portal')
@php
    $me = auth()->user();
    $editRoute = $me->isAdmin() ? null : ($lead->partner_id === $me->id && $me->isPartner() ? 'partner.leads.edit' : ($lead->assigned_to === $me->id && $me->isAgent() ? 'agent.leads.edit' : null));
    $stages = \App\Models\Lead::STATUSES;
    $currentIdx = array_search($lead->status, $stages);
@endphp
@section('title', $lead->name)
@section('subtitle', label($lead->interest).' lead · '.label($lead->source).' · added '.$lead->created_at->diffForHumans())
@section('actions')
    <a href="{{ route('crm.board') }}" class="btn btn-light btn-sm"><i class="bi bi-kanban"></i> Board</a>
    @if ($editRoute)<a href="{{ route($editRoute, $lead) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>@endif
@endsection

@section('content')
{{-- Stage progress --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('crm.leads.move', $lead) }}" class="stage-track">@csrf @method('PATCH')
            @foreach ($stages as $i => $s)
                <button name="status" value="{{ $s }}" class="stage-pill {{ $s === $lead->status ? 'current' : '' }} {{ $i < $currentIdx && ! in_array($lead->status, ['lost']) ? 'done' : '' }} stage-{{ $s }}">
                    {{ label($s) }}
                </button>
            @endforeach
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Log activity --}}
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-journal-plus me-1"></i> Log activity</div>
            <div class="card-body">
                <form method="POST" action="{{ route('crm.leads.activities.store', $lead) }}">@csrf
                    <div class="activity-types mb-2" role="radiogroup">
                        @foreach (['call' => 'telephone', 'whatsapp' => 'whatsapp', 'email' => 'envelope', 'meeting' => 'people', 'note' => 'sticky'] as $t => $ic)
                            <input type="radio" class="btn-check" name="type" id="t-{{ $t }}" value="{{ $t }}" @checked($loop->first)>
                            <label class="btn btn-outline-primary btn-sm" for="t-{{ $t }}"><i class="bi bi-{{ $ic }}"></i> {{ label($t) }}</label>
                        @endforeach
                    </div>
                    <textarea name="body" rows="3" class="form-control mb-2" placeholder="What happened? e.g. Called — interested in 3-bed in Kimihurura, budget flexible, wants a viewing Saturday." required></textarea>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <label class="small text-muted mb-0" for="nfu">Next follow-up</label>
                        <input type="date" id="nfu" name="next_follow_up" class="form-control form-control-sm" style="width:auto" value="{{ $lead->next_follow_up?->toDateString() }}">
                        <button class="btn btn-primary btn-sm ms-auto"><i class="bi bi-check2"></i> Save activity</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Timeline --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Activity timeline</span><span class="small text-muted">{{ $lead->activities->count() }} entries</span></div>
            <div class="card-body">
                <ul class="activity-feed">
                    @forelse ($lead->activities as $a)
                        <li class="type-{{ $a->type }}">
                            <span class="af-ico"><i class="bi bi-{{ $a->icon }}"></i></span>
                            <div class="af-body">
                                <div class="d-flex justify-content-between flex-wrap gap-1">
                                    <span class="fw-semibold text-navy small">{{ $a->type === 'status_change' ? 'Stage changed' : label($a->type) }} <span class="text-muted fw-normal">· {{ $a->user?->name ?? 'System' }}</span></span>
                                    <span class="small text-muted" title="{{ $a->created_at->format('d M Y H:i') }}">{{ $a->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="small mt-1" style="white-space:pre-line">{{ $a->body }}</div>
                            </div>
                        </li>
                    @empty
                        <li class="text-muted small">No activity yet — log your first call above.</li>
                    @endforelse
                    @if ($lead->notes)
                        <li class="type-note">
                            <span class="af-ico"><i class="bi bi-inbox"></i></span>
                            <div class="af-body"><div class="fw-semibold text-navy small">Original request <span class="text-muted fw-normal">· {{ $lead->created_at->format('d M Y') }}</span></div><div class="small mt-1" style="white-space:pre-line">{{ $lead->notes }}</div></div>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="lead-avatar">{{ collect(explode(' ', $lead->name))->map(fn ($x) => mb_substr($x, 0, 1))->take(2)->implode('') }}</div>
                    <div class="min-w-0"><div class="fw-bold text-navy">{{ $lead->name }}</div><x-status :value="$lead->status" /> <span class="badge bg-{{ $lead->priority === 'high' ? 'danger' : ($lead->priority === 'medium' ? 'warning' : 'secondary') }}-subtle text-{{ $lead->priority === 'high' ? 'danger' : ($lead->priority === 'medium' ? 'warning' : 'secondary') }}-emphasis">{{ label($lead->priority) }}</span></div>
                </div>
                <div class="d-flex gap-2 mb-3">
                    <a href="tel:{{ preg_replace('/\s+/', '', $lead->phone) }}" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-telephone"></i> Call</a>
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $lead->phone) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm flex-fill"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    @if ($lead->email)<a href="mailto:{{ $lead->email }}" class="btn btn-light btn-sm"><i class="bi bi-envelope"></i></a>@endif
                </div>
                @if ($lead->client_id && ! $me->isAdmin())
                    <form method="POST" action="{{ route('messages.start') }}" class="mb-3">@csrf
                        <input type="hidden" name="client_id" value="{{ $lead->client_id }}"><input type="hidden" name="property_id" value="{{ $lead->property_id }}">
                        <button class="btn btn-light btn-sm w-100"><i class="bi bi-chat-left-text"></i> Message in Terra</button>
                    </form>
                @endif
                <dl class="kv">
                    <dt>Phone</dt><dd>{{ $lead->phone }}</dd>
                    @if ($lead->email)<dt>Email</dt><dd class="text-truncate">{{ $lead->email }}</dd>@endif
                    <dt>Budget</dt><dd>{{ $lead->budget ? money($lead->budget) : '—' }}</dd>
                    <dt>Looking for</dt><dd>{{ label($lead->interest) }}{{ $lead->property_type ? ' · '.label($lead->property_type) : '' }}</dd>
                    <dt>Area</dt><dd>{{ $lead->preferred_location ?? '—' }}</dd>
                    <dt>Follow-up</dt><dd class="{{ $lead->is_overdue ? 'text-danger fw-semibold' : '' }}">{{ $lead->next_follow_up?->format('D d M Y') ?? '—' }}</dd>
                    <dt>Owner</dt><dd>{{ $lead->assignee?->name ?? 'Unassigned' }}</dd>
                    @if ($lead->referrer)<dt>Referred by</dt><dd>{{ $lead->referrer->name }}</dd>@endif
                </dl>
            </div>
        </div>

        @if ($lead->property)
            <div class="card mb-4">
                <div class="card-header">Interested in</div>
                <a href="{{ route('properties.show', $lead->property) }}" target="_blank" class="d-flex gap-3 p-3 text-decoration-none">
                    <img src="{{ $lead->property->cover_url }}" class="thumb" style="width:72px;height:56px" alt="">
                    <div class="min-w-0"><div class="fw-semibold text-navy text-truncate">{{ $lead->property->title }}</div><div class="small text-muted">{{ $lead->property->price_label }}</div></div>
                </a>
            </div>
        @endif

        @if ($related)
            <div class="card">
                <div class="card-header">Client activity</div>
                <ul class="list-group list-group-flush small">
                    @foreach ($related['appointments'] as $ap)
                        <li class="list-group-item d-flex justify-content-between gap-2"><span class="text-truncate"><i class="bi bi-calendar-event text-muted"></i> {{ $ap->property->title }}</span><x-status :value="$ap->status" /></li>
                    @endforeach
                    @foreach ($related['offers'] as $of)
                        <li class="list-group-item d-flex justify-content-between gap-2"><span class="text-truncate"><i class="bi bi-cash-coin text-muted"></i> {{ short_money($of->amount) }} · {{ $of->property->title }}</span><x-status :value="$of->status" /></li>
                    @endforeach
                    @if ($related['appointments']->isEmpty() && $related['offers']->isEmpty())<li class="list-group-item text-muted">No viewings or offers yet.</li>@endif
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
