@extends('layouts.app')

@section('title', 'New project')

@section('content')
<div class="card">
    <h2>New project</h2>

    <form action="{{ route('projects.store') }}" method="POST" novalidate>
        @csrf
        @include('projects._form')

        <button type="submit" class="btn">Create project</button>
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection