@extends('layouts.app')

@section('title', 'My projects')

@section('content')
<div class="header-row">
    <h2>My projects</h2>
    <a href="{{ route('projects.create') }}" class="btn">New project</a>
</div>

<div class="card">
    @if ($projects->isEmpty())
        <p class="muted">You have no projects yet.</p>
    @else
        <table class="table-stack">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Deadline</th>
                    <th>Tasks</th>
                    <th>Done</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($projects as $project)
                    <tr>
                        <td data-label="Name"><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a></td>
                        <td data-label="Deadline">{{ $project->deadline?->format('d M Y') ?? '-' }}</td>
                        <td data-label="Tasks">{{ $project->tasks_count }}</td>
                        <td data-label="Done">{{ $project->done_tasks_count }}</td>
                        <td data-label="Actions">
                            <div class="actions">
                                <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-secondary">Edit</a>
                                <form action="{{ route('projects.destroy', $project) }}" method="POST"
                                      data-confirm="Delete this project and all its tasks?">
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

        {{ $projects->links() }}
    @endif
</div>
@endsection