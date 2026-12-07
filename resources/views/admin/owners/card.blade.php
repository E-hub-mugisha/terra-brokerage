@if ($owner)
<div class="card mb-4 border border-warning-subtle">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-vcard me-1"></i> Owner (CRM)</span>
        <a href="{{ route('admin.owners.show', $owner) }}" class="small">Full profile</a>
    </div>
    <div class="card-body">
        <div class="d-flex align-items-center gap-3 mb-3">
            @if ($owner->photo_url)
                <a href="{{ $owner->photo_url }}" target="_blank" class="flex-shrink-0"><img src="{{ $owner->photo_url }}" alt="{{ $owner->full_name }}" class="rounded-circle" style="width:52px;height:52px;object-fit:cover"></a>
            @else
                <div class="rounded-circle bg-gold-light text-gold fw-bold d-grid flex-shrink-0" style="width:52px;height:52px;place-items:center">{{ $owner->initials }}</div>
            @endif
            <div><div class="fw-bold">{{ $owner->full_name }}</div><div class="small text-muted">{{ $owner->occupation ?? 'Property owner' }}</div></div>
        </div>
        <div class="d-grid gap-2 small">
            <a href="tel:{{ $owner->phone }}" class="text-decoration-none"><i class="bi bi-telephone me-2 text-terra"></i>{{ $owner->phone }}</a>
            @if ($owner->alt_phone)<div><i class="bi bi-telephone-plus me-2 text-terra"></i>{{ $owner->alt_phone }}</div>@endif
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $owner->phone) }}" target="_blank" class="text-decoration-none"><i class="bi bi-whatsapp me-2 text-success"></i>WhatsApp</a>
            @if ($owner->email)<a href="mailto:{{ $owner->email }}" class="text-decoration-none"><i class="bi bi-envelope me-2 text-terra"></i>{{ $owner->email }}</a>@endif
            @if ($owner->national_id)<div><i class="bi bi-credit-card-2-front me-2 text-terra"></i>ID {{ $owner->national_id }}</div>@endif
            @if ($owner->address)<div><i class="bi bi-geo-alt me-2 text-terra"></i>{{ $owner->address }}</div>@endif
            <div><i class="bi bi-chat-heart me-2 text-terra"></i>Prefers {{ label($owner->preferred_contact) }}{{ $owner->best_time_to_call ? ' · '.$owner->best_time_to_call : '' }}</div>
            <div><i class="bi bi-clock-history me-2 text-terra"></i>Last contacted: {{ $owner->last_contacted_at?->format('d M Y') ?? 'never' }}</div>
        </div>
        @if ($owner->notes)<div class="small bg-gold-light rounded p-2 mt-3" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($owner->notes, 400) }}</div>@endif
    </div>
</div>
@else
<div class="card mb-4"><div class="card-body small text-muted"><i class="bi bi-person-x me-1"></i> No owner linked. <a href="{{ isset($property) ? route('admin.properties.edit', $property) : '#' }}">Add owner details</a>.</div></div>
@endif
