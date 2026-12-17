@extends('layouts.app')

@section('title', $task->title)

@section('content')
<div class="header-row">
    <h2>{{ $task->title }}</h2>
    <div class="actions">
        @can('update', $task)
            <a href="{{ route('projects.tasks.edit', [$project, $task]) }}" class="btn btn-sm btn-secondary">Edit</a>
            <form action="{{ route('projects.tasks.destroy', [$project, $task]) }}" method="POST"
                  onsubmit="return confirm('Delete this task?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
        @endcan

        @can('view', $project)
            <a href="{{ route('projects.show', $project) }}" class="btn btn-sm btn-secondary">Back to project</a>
        @else
            <a href="{{ route('my-tasks') }}" class="btn btn-sm btn-secondary">Back to my tasks</a>
        @endcan
    </div>
</div>

<div class="card" style="margin-bottom:16px">
    <p>{{ $task->description ?: 'No description.' }}</p>

    <table>
        <tr><th style="width:160px">Project</th><td>{{ $project->name }}</td></tr>
        <tr><th>Status</th><td>{{ ucfirst(str_replace('_', ' ', $task->status)) }}</td></tr>
        <tr><th>Priority</th><td>{{ ucfirst($task->priority) }}</td></tr>
        <tr><th>Assignee</th><td>{{ $task->assignee?->name ?? 'Unassigned' }}</td></tr>
        <tr><th>Due date</th><td>{{ $task->due_date?->format('d M Y') ?? '-' }}</td></tr>
        <tr>
            <th>Tags</th>
            <td>
                @forelse ($task->tags as $tag)
                    <span class="badge">{{ $tag->name }}</span>
                @empty
                    -
                @endforelse
            </td>
        </tr>
    </table>
</div>

@can('updateStatus', $task)
    <div class="card">
        <h3>Change status</h3>
        <form action="{{ route('projects.tasks.status', [$project, $task]) }}" method="POST" class="inline-form">
            @csrf
            @method('PATCH')
            <select name="status">
                @foreach (\App\Models\Task::STATUSES as $value)
                    <option value="{{ $value }}" @selected($task->status === $value)>
                        {{ ucfirst(str_replace('_', ' ', $value)) }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm">Update status</button>
        </form>
        @error('status') <div class="error">{{ $message }}</div> @enderror
    </div>
@endcan
@endsection