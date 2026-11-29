@extends('layouts.portal')
@section('title', 'System settings')
@section('subtitle', 'Platform details, commission rules and payment instructions')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
    <div class="row g-4">
        @foreach ($groups as $group => $fields)
            <div class="col-lg-{{ $group === 'General' ? 12 : 6 }}">
                <div class="card h-100">
                    <div class="card-header">{{ $group }}</div>
                    <div class="card-body row g-3">
                        @foreach ($fields as $key => [$label, $type, $default])
                            <div class="{{ $type === 'textarea' ? 'col-12' : ($group === 'General' ? 'col-md-4' : 'col-12') }}">
                                <label class="form-label small">{{ $label }}</label>
                                @if ($type === 'textarea')
                                    <textarea name="{{ $key }}" rows="2" class="form-control">{{ old($key, setting($key, $default)) }}</textarea>
                                @else
                                    <input type="{{ $type }}" step="0.5" name="{{ $key }}" value="{{ old($key, setting($key, $default)) }}" class="form-control">
                                @endif
                            </div>
                        @endforeach
                        @if ($group === 'Commissions')
                            <div class="col-12 small text-muted bg-surface rounded p-3">
                                <strong>How commission is split when a deal completes:</strong><br>
                                • <em>In-house deal:</em> agent earns their personal share %; Terra keeps the rest.<br>
                                • <em>Partner deal:</em> Terra keeps the plan's platform fee %; the partner gets the remainder, out of which a subcontractor earns their share %.<br>
                                • <em>Referral:</em> if the client was referred by a partner, the referral % is paid from Terra's share.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-4"><button class="btn btn-primary btn-lg"><i class="bi bi-check2"></i> Save settings</button></div>
</form>
@endsection
