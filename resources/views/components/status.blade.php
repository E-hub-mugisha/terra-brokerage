@props(['value'])
@php $c = status_color($value); @endphp
<span {{ $attributes->merge(['class' => 'status-pill bg-'.$c.'-subtle text-'.$c.'-emphasis border-'.$c.'-subtle']) }}>{{ label($value) }}</span>
