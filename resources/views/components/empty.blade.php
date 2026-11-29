@props(['icon' => 'inbox', 'title' => 'Nothing here yet', 'text' => null])
<div class="empty-state">
    <div class="ico"><i class="bi bi-{{ $icon }}"></i></div>
    <div class="t">{{ $title }}</div>
    @if ($text)<div class="d">{{ $text }}</div>@endif
    {{ $slot }}
</div>
