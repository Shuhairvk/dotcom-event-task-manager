@extends('layouts.app')

@section('title', 'New task')

@section('content')
<div class="card">
    <h2>New task in {{ $project->name }}</h2>

    <form action="{{ route('projects.tasks.store', $project) }}" method="POST" novalidate>
        @csrf
        @include('tasks._form')

        <button type="submit" class="btn">Create task</button>
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection