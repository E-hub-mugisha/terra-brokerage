@extends('layouts.portal')
@php
    $me = auth()->user();
    $listRoute = $me->isAdmin() ? 'admin.leads.index' : $me->role.'.leads.index';
    $stageIcons = ['new' => 'stars', 'contacted' => 'telephone-outbound', 'qualified' => 'patch-check', 'negotiation' => 'chat-square-quote', 'won' => 'trophy', 'lost' => 'x-octagon'];
@endphp
@section('title', 'Pipeline board')
@section('subtitle', 'Drag leads between stages. Open a card to log calls, meetings and notes.')
@section('actions')
    <a href="{{ route($listRoute) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-list-ul"></i> List view</a>
    @unless ($me->isAdmin())<a href="{{ route($me->role.'.leads.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New lead</a>@endunless
@endsection

@section('content')
<div class="row g-3 mb-3">
    @php $open = collect(['new', 'contacted', 'qualified', 'negotiation'])->sum(fn ($s) => $leads->get($s)?->count() ?? 0); @endphp
    <div class="col-6 col-lg-3"><x-stat label="Open leads" :value="$open" icon="funnel" color="primary" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pipeline value" :value="short_money($value)" icon="cash-stack" color="warning" hint="Qualified + negotiating budgets" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Follow-ups overdue" :value="$leads->flatten()->filter->is_overdue->count()" icon="alarm" color="danger" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Won (60 days)" :value="$leads->get('won')?->count() ?? 0" icon="trophy" color="success" /></div>
</div>

<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-center">
        <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name or phone"></div>
        <div class="col-6 col-md-2"><select name="priority" class="form-select form-select-sm"><option value="">Any priority</option>@foreach (['high', 'medium', 'low'] as $pr)<option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ label($pr) }}</option>@endforeach</select></div>
        @if ($agents->isNotEmpty())
            <div class="col-6 col-md-3"><select name="agent" class="form-select form-select-sm"><option value="">All agents</option>@foreach ($agents as $a)<option value="{{ $a->id }}" @selected(request('agent') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100">Filter</button></div>
    </div>
</form>

<div class="kanban" data-kanban data-move-url="{{ url('crm/leads/__ID__/status') }}">
    @foreach (\App\Models\Lead::STATUSES as $stage)
        @php $items = $leads->get($stage, collect()); @endphp
        <section class="kanban-col stage-{{ $stage }}" data-stage="{{ $stage }}">
            <header class="kanban-head">
                <span><i class="bi bi-{{ $stageIcons[$stage] }}"></i> {{ label($stage) }}</span>
                <span class="kanban-count" data-count>{{ $items->count() }}</span>
            </header>
            <div class="kanban-sum">{{ $items->sum('budget') ? short_money($items->sum('budget')) : '—' }}</div>
            <div class="kanban-cards" data-dropzone>
                @foreach ($items as $lead)
                    <article class="kanban-card" draggable="true" data-id="{{ $lead->id }}" tabindex="0">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <a href="{{ route('crm.leads.show', $lead) }}" class="kc-name stretched-link" draggable="false">{{ $lead->name }}</a>
                            <span class="prio prio-{{ $lead->priority }}" title="{{ label($lead->priority) }} priority"></span>
                        </div>
                        <div class="kc-meta">{{ label($lead->interest) }}{{ $lead->property_type ? ' · '.label($lead->property_type) : '' }}{{ $lead->preferred_location ? ' · '.$lead->preferred_location : '' }}</div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="kc-budget">{{ $lead->budget ? short_money($lead->budget) : '' }}</span>
                            @if ($lead->next_follow_up)
                                <span class="kc-due {{ $lead->is_overdue ? 'overdue' : ($lead->next_follow_up->isToday() ? 'today' : '') }}"><i class="bi bi-alarm"></i> {{ $lead->next_follow_up->isToday() ? 'Today' : $lead->next_follow_up->format('d M') }}</span>
                            @endif
                        </div>
                        @if (! $me->isAgent() && $lead->assignee)
                            <div class="kc-owner"><img src="{{ $lead->assignee->avatar_url }}" alt=""> {{ $lead->assignee->name }}</div>
                        @endif
                    </article>
                @endforeach
                <div class="kanban-empty">Drop here</div>
            </div>
        </section>
    @endforeach
</div>
<p class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Won and lost columns show the last 60 days. Every move is recorded in the lead's activity log.</p>
@endsection
