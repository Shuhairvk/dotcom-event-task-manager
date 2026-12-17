@extends('layouts.app')

@section('title', 'Edit task')

@section('content')
<div class="card">
    <h2>Edit task</h2>

    <form action="{{ route('projects.tasks.update', [$project, $task]) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('tasks._form')

        <button type="submit" class="btn">Save changes</button>
        <a href="{{ route('projects.tasks.show', [$project, $task]) }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection