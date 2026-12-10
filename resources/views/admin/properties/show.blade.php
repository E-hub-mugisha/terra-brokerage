@extends('layouts.portal')
@section('title', $property->title)
@section('subtitle', $property->reference.' · '.label($property->type).' for '.$property->purpose.' · '.$property->location_label)
@section('actions')
    <a href="{{ route('properties.show', $property) }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-up-right"></i> Public page</a>
    <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
    @if ($property->transactions()->exists())
        <span class="d-inline-block" tabindex="0" title="Has deal records, so it cannot be deleted. Mark it sold or rented instead."><button class="btn btn-outline-danger btn-sm" disabled><i class="bi bi-trash"></i> Delete</button></span>
    @else
        <form method="POST" action="{{ route('admin.properties.destroy', $property) }}" class="d-inline" data-confirm="Delete “{{ $property->title }}” ({{ $property->reference }})? Its photos, viewings and offers are deleted too. This cannot be undone.">@csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
        </form>
    @endif
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <img src="{{ $property->cover_url }}" class="card-img-top" style="max-height:340px;object-fit:cover" alt="">
            @if ($property->images->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 p-3 border-bottom">
                    @foreach ($property->images as $img)
                        <div class="position-relative">
                            <a href="{{ $img->url }}" target="_blank"><img src="{{ $img->url }}" class="rounded border" style="width:96px;height:70px;object-fit:cover" alt="Photo {{ $loop->iteration }}"></a>
                            @if ($property->cover_image === $img->path)<span class="badge bg-dark position-absolute bottom-0 start-0 m-1">Cover</span>@endif
                            <form method="POST" action="{{ route('properties.images.destroy', [$property, $img]) }}" class="position-absolute top-0 end-0 m-1" data-confirm="Delete this photo? This cannot be undone.">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger py-0 px-1" title="Delete photo" aria-label="Delete photo {{ $loop->iteration }}"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div class="fs-4 fw-bold text-terra">{{ $property->price_label }}</div>
                    <div><x-status :value="$property->status" /> @if ($property->is_featured)<span class="badge badge-featured">Featured</span>@endif</div>
                </div>
                <p class="small text-muted" style="white-space:pre-line">{{ $property->description }}</p>
                <div class="small">{{ $property->bedrooms ? $property->bedrooms.' bedrooms · ' : '' }}{{ $property->bathrooms ? $property->bathrooms.' bathrooms · ' : '' }}{{ $property->area_sqm ? number_format($property->area_sqm).' m² built · ' : '' }}{{ $property->plot_sqm ? number_format($property->plot_sqm).' m² plot · ' : '' }}{{ number_format($property->views) }} views</div>
                @if ($property->status === 'pending')
                    <hr>
                    <div class="d-flex gap-2 flex-wrap">
                        <form method="POST" action="{{ route('admin.properties.approve', $property) }}">@csrf @method('PATCH')<button class="btn btn-primary btn-sm">Approve</button></form>
                        <form method="POST" action="{{ route('admin.properties.reject', $property) }}" class="d-flex gap-2">@csrf @method('PATCH')<input name="rejection_reason" class="form-control form-control-sm" placeholder="Rejection reason" required><button class="btn btn-outline-danger btn-sm">Reject</button></form>
                    </div>
                @endif
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-6"><div class="card h-100"><div class="card-header">Offers ({{ $offers->count() }})</div><div class="list-group list-group-flush">
                @forelse ($offers as $o)<div class="list-group-item small d-flex justify-content-between"><span>{{ $o->client->name }} · <strong>{{ money($o->amount) }}</strong></span><x-status :value="$o->status" /></div>@empty<div class="list-group-item small text-muted">No offers.</div>@endforelse
            </div></div></div>
            <div class="col-md-6"><div class="card h-100"><div class="card-header">Viewings ({{ $appointments->count() }})</div><div class="list-group list-group-flush">
                @forelse ($appointments as $a)<div class="list-group-item small d-flex justify-content-between"><span>{{ $a->scheduled_at->format('d M H:i') }} · {{ $a->client->name }}</span><x-status :value="$a->status" /></div>@empty<div class="list-group-item small text-muted">No viewings.</div>@endforelse
            </div></div></div>
            <div class="col-md-6"><div class="card h-100"><div class="card-header">Inquiries</div><div class="list-group list-group-flush">
                @forelse ($inquiries as $i)<div class="list-group-item small"><strong>{{ $i->name }}</strong> · {{ $i->phone }}<div class="text-muted">{{ \Illuminate\Support\Str::limit($i->message, 80) }}</div></div>@empty<div class="list-group-item small text-muted">No inquiries.</div>@endforelse
            </div></div></div>
            <div class="col-md-6"><div class="card h-100"><div class="card-header">Transactions</div><div class="list-group list-group-flush">
                @forelse ($transactions as $t)<a href="{{ route('admin.transactions.show', $t) }}" class="list-group-item list-group-item-action small d-flex justify-content-between"><span>{{ $t->reference }} · {{ money($t->amount) }}</span><x-status :value="$t->status" /></a>@empty<div class="list-group-item small text-muted">No transactions.</div>@endforelse
            </div></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        @include('admin.owners.card', ['owner' => $property->owner])
        <div class="card">
            <div class="card-header">Listing info</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Agent</span>{{ $property->agent?->name ?? '—' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Partner</span>{{ $property->partner?->company_name ?? 'Terra in-house' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Submitted by</span>{{ $property->submitter?->name ?? '—' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Approved</span>{{ $property->approved_at ? $property->approved_at->format('d M Y').' by '.$property->approver?->name : '—' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Commission</span>{{ $property->commission_rate }}%</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Created</span>{{ $property->created_at->format('d M Y') }}</li>
                @if ($property->rejection_reason)<li class="list-group-item text-danger">Rejected: {{ $property->rejection_reason }}</li>@endif
            </ul>
        </div>
    </div>
</div>
@endsection
