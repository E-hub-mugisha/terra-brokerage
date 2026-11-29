@extends('layouts.portal')
@section('title', 'Saved properties')
@section('subtitle', 'Properties you have shortlisted')

@section('content')
<div class="row g-4">
    @forelse ($properties as $property)
        <div class="col-md-6 col-xl-4"><x-property-card :property="$property" /></div>
    @empty
        <div class="col-12"><div class="card"><x-empty icon="heart" title="No saved properties" text="Tap the heart on any listing to save it here."><a href="{{ route('properties.index') }}" class="btn btn-primary btn-sm mt-3">Browse properties</a></x-empty></div></div>
    @endforelse
</div>
<div class="mt-4">{{ $properties->links() }}</div>
@endsection
