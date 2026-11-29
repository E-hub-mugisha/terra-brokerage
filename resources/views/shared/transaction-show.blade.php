@extends('layouts.portal')
@php $p = auth()->user()->role; @endphp
@section('title', 'Transaction '.$transaction->reference)
@section('subtitle', $transaction->property->title)
@section('actions')<a href="{{ route($p.'.transactions.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
@include('shared.transaction-detail', [
    'canUpdate' => $p === 'admin' || ! in_array($transaction->status, ['completed', 'cancelled']),
    'showCommissions' => true,
])
@endsection
