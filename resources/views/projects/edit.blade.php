@extends('layouts.app')

@section('title', 'Edit project')

@section('content')
<div class="card">
    <h2>Edit project</h2>

    <form action="{{ route('projects.update', $project) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('projects._form')

        <button type="submit" class="btn">Save changes</button>
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection