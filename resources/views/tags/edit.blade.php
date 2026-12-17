@extends('layouts.app')

@section('title', 'Edit tag')

@section('content')
<div class="card">
    <h2>Edit tag</h2>

    <form action="{{ route('tags.update', $tag) }}" method="POST" novalidate>
        @csrf
        @method('PUT')

        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $tag->name) }}" class="{{ $errors->has('name') ? 'invalid' : '' }}">
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <button type="submit" class="btn">Save changes</button>
        <a href="{{ route('tags.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection