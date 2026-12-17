@extends('layouts.app')

@section('title', 'Tags')

@section('content')
<h2>Tags</h2>

<div class="card" style="margin-bottom:16px">
    <form action="{{ route('tags.store') }}" method="POST" novalidate>
        @csrf
        <label for="name">New tag</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" class="{{ $errors->has('name') ? 'invalid' : '' }}">
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <button type="submit" class="btn">Add tag</button>
    </form>
</div>

<div class="card">
    @if ($tags->isEmpty())
        <p class="muted">No tags yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Used on tasks</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tags as $tag)
                    <tr>
                        <td><span class="badge">{{ $tag->name }}</span></td>
                        <td>{{ $tag->tasks_count }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('tags.edit', $tag) }}" class="btn btn-sm btn-secondary">Edit</a>
                                <form action="{{ route('tags.destroy', $tag) }}" method="POST"
                                      onsubmit="return confirm('Delete this tag? It will be removed from {{ $tag->tasks_count }} task(s). The tasks themselves are kept.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $tags->links() }}
    @endif
</div>
@endsection