@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<h2>Welcome back, {{ auth()->user()->name }}</h2>
<p class="muted" style="margin-top:-8px; margin-bottom:18px">Here is where your events and campaigns stand today.</p>

<div class="stats">
    <div class="card stat">
        <div class="number">{{ $projectsCount }}</div>
        <div>My projects</div>
    </div>
    <div class="card stat">
        <div class="number">{{ $assignedCount }}</div>
        <div>Tasks assigned to me</div>
    </div>
    <div class="card stat">
        <div class="number">{{ $openCount }}</div>
        <div>My open tasks</div>
    </div>
</div>
@endsection