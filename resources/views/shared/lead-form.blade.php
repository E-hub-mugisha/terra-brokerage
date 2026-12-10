@extends('layouts.portal')
@php $p = auth()->user()->role; $editing = $lead->exists; @endphp
@section('title', $editing ? 'Update lead' : 'New lead')
@section('subtitle', $editing ? $lead->name.' · created '.$lead->created_at->diffForHumans() : 'Capture a prospect and track them through your pipeline')
@section('actions')<a href="{{ route($p.'.leads.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
<form method="POST" action="{{ $editing ? route($p.'.leads.update', $lead) : route($p.'.leads.store') }}">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body row g-3">
                    <div class="col-md-4"><label class="form-label">Name *</label><input name="name" class="form-control" value="{{ old('name', $lead->name) }}" required></div>
                    <div class="col-md-4"><label class="form-label">Phone *</label><input name="phone" class="form-control" value="{{ old('phone', $lead->phone) }}" required></div>
                    <div class="col-md-4"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email', $lead->email) }}"></div>
                    <div class="col-md-4"><label class="form-label">Interested in</label><select name="interest" class="form-select">@foreach (['buy', 'rent', 'sell', 'invest'] as $v)<option value="{{ $v }}" @selected(old('interest', $lead->interest) === $v)>{{ label($v) }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Property type</label><select name="property_type" class="form-select"><option value="">Any</option>@foreach (\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(old('property_type', $lead->property_type) === $t)>{{ label($t) }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Budget (RWF)</label><input type="number" name="budget" class="form-control" value="{{ old('budget', $lead->budget ? (int) $lead->budget : '') }}"></div>
                    <div class="col-md-6"><label class="form-label">Preferred location</label><input name="preferred_location" class="form-control" value="{{ old('preferred_location', $lead->preferred_location) }}"></div>
                    <div class="col-md-6"><label class="form-label">Related property</label><select name="property_id" class="form-select" data-autofill><option value="">—</option>@foreach ($properties as $pr)<option value="{{ $pr->id }}" data-fill="{{ json_encode(['interest' => $pr->purpose === 'rent' ? 'rent' : 'buy', 'property_type' => $pr->type, 'budget' => (int) $pr->price, 'preferred_location' => collect([$pr->sector, $pr->district])->filter()->implode(', ')]) }}" @selected(old('property_id', $lead->property_id) == $pr->id)>{{ $pr->reference }} · {{ $pr->title }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" rows="5" class="form-control" placeholder="Conversation history, requirements, objections...">{{ old('notes', $lead->notes) }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body row g-3">
                    <div class="col-12"><label class="form-label">Pipeline stage</label><select name="status" class="form-select">@foreach (\App\Models\Lead::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $lead->status) === $s)>{{ label($s) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Priority</label><select name="priority" class="form-select">@foreach (['low', 'medium', 'high'] as $v)<option value="{{ $v }}" @selected(old('priority', $lead->priority) === $v)>{{ label($v) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Source</label><select name="source" class="form-select">@foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected(old('source', $lead->source) === $s)>{{ label($s) }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">Next follow-up</label><input type="date" name="next_follow_up" class="form-control" value="{{ old('next_follow_up', $lead->next_follow_up?->format('Y-m-d')) }}"></div>
                    @if ($p === 'partner' && isset($subcontractors))
                        <div class="col-12"><label class="form-label">Assign to</label><select name="assigned_to" class="form-select"><option value="">Unassigned</option><option value="{{ auth()->id() }}" @selected(old('assigned_to', $lead->assigned_to) == auth()->id())>Me</option>@foreach ($subcontractors as $s)<option value="{{ $s->id }}" @selected(old('assigned_to', $lead->assigned_to) == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                    @endif
                    <div class="col-12 d-grid"><button class="btn btn-primary">{{ $editing ? 'Save lead' : 'Add lead' }}</button></div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
