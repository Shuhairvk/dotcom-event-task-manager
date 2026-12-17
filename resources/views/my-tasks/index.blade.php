@extends('layouts.app')

@section('title', 'My tasks')

@section('content')
<h2>My tasks</h2>

<div id="my-tasks-app" data-endpoint="{{ route('my-tasks.data') }}">
    <p class="muted">Loading...</p>
</div>
@endsection

@push('scripts')
    @viteReactRefresh
    @vite('resources/js/my-tasks.jsx')
@endpush