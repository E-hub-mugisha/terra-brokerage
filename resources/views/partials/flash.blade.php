@php $floating = $floating ?? false; @endphp
@if (session('success') || session('error') || session('warning') || session('status'))
    <div class="@if($floating) container mt-3 @endif">
        @foreach (['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'exclamation-triangle', 'status' => 'info-circle'] as $key => $icon)
            @if (session($key))
                <div class="alert alert-{{ $key === 'error' ? 'danger' : ($key === 'status' ? 'info' : $key) }} alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-{{ $icon }}"></i> <div>{{ session($key) }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        @endforeach
    </div>
@endif
@if ($errors->any() && ! $floating)
    <div class="alert alert-danger">
        <strong><i class="bi bi-exclamation-octagon me-1"></i> Please fix the following:</strong>
        <ul class="mb-0 mt-1 small">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
