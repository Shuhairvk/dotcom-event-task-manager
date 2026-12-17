@extends('layouts.app')

@section('title', 'Forbidden')

@section('content')
<div class="card" style="text-align:center">
    <h1>403</h1>
    <p>You are not allowed to do this.</p>
    <a href="{{ route('dashboard') }}" class="btn">Back to dashboard</a>
</div>
@endsection