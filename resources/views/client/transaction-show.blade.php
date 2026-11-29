@extends('layouts.portal')
@section('title', 'Transaction '.$transaction->reference)
@section('subtitle', $transaction->property->title)
@section('actions')<a href="{{ route('client.transactions') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>@endsection

@section('content')
@include('shared.transaction-detail', ['canUpdate' => false, 'showCommissions' => false])
@endsection
