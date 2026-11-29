@extends('layouts.portal')
@section('title', 'Inquiries')
@section('subtitle', 'Messages from the website — property questions, service requests and general contact')

@section('content')
<form class="d-flex flex-wrap gap-2 mb-3">
    <select name="status" class="form-select w-auto" onchange="this.form.submit()"><option value="">Any status</option>@foreach (['new', 'responded', 'closed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
    <select name="type" class="form-select w-auto" onchange="this.form.submit()"><option value="">Any type</option>@foreach (['property', 'service', 'general'] as $s)<option value="{{ $s }}" @selected(request('type') === $s)>{{ label($s) }}</option>@endforeach</select>
</form>
@forelse ($inquiries as $i)
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div>
                    <div class="fw-semibold">{{ $i->subject ?? 'Inquiry' }} <span class="badge bg-light text-dark">{{ label($i->type) }}</span></div>
                    <div class="small text-muted">{{ $i->name }} · <a href="mailto:{{ $i->email }}">{{ $i->email }}</a> · {{ $i->phone }} · {{ $i->created_at->diffForHumans() }}
                        @if ($i->property) · <a href="{{ route('admin.properties.show', $i->property) }}">{{ $i->property->reference }}</a>@endif</div>
                </div>
                <x-status :value="$i->status" />
            </div>
            <div class="small bg-surface rounded p-2 mb-3">{{ $i->message }}</div>
            <form method="POST" action="{{ route('admin.inquiries.update', $i) }}" class="row g-2 align-items-end">@csrf @method('PATCH')
                <div class="col-md-6"><textarea name="response" rows="2" class="form-control form-control-sm" placeholder="Response (visible to the client in their portal)">{{ $i->response }}</textarea></div>
                <div class="col-md-2"><select name="assigned_to" class="form-select form-select-sm"><option value="">Unassigned</option>@foreach ($agents as $a)<option value="{{ $a->id }}" @selected($i->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><select name="status" class="form-select form-select-sm">@foreach (['new', 'responded', 'closed'] as $s)<option value="{{ $s }}" @selected($i->status === $s)>{{ label($s) }}</option>@endforeach</select></div>
                <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-primary flex-fill">Save</button></div>
            </form>
            <form method="POST" action="{{ route('admin.inquiries.convert', $i) }}" class="mt-2">@csrf<button class="btn btn-link btn-sm p-0"><i class="bi bi-funnel"></i> Convert to lead</button></form>
        </div>
    </div>
@empty
    <div class="card"><x-empty icon="chat-dots" title="No inquiries" /></div>
@endforelse
{{ $inquiries->links() }}
@endsection
