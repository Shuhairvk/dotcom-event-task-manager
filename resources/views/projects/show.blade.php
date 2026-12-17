@extends('layouts.app')

@section('title', $project->name)

@section('content')
<div class="header-row">
    <h2>{{ $project->name }}</h2>
    <div class="actions">
        <a href="{{ route('projects.tasks.create', $project) }}" class="btn btn-sm">Add task</a>
        <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-secondary">Edit project</a>
        <a href="{{ route('projects.index') }}" class="btn btn-sm btn-secondary">Back</a>
    </div>
</div>

<div class="card" style="margin-bottom:16px">
    <p>{{ $project->description ?: 'No description.' }}</p>
    <p class="muted">Deadline: {{ $project->deadline?->format('d M Y') ?? '-' }}</p>
</div>

<div class="card">
    <h3>Tasks</h3>

    <div class="filters">
        @foreach (['' => 'All', 'todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done'] as $value => $label)
            <a href="{{ route('projects.show', ['project' => $project, 'status' => $value ?: null]) }}"
               class="{{ ($status ?? '') === $value ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($tasks->isEmpty())
        <p class="muted">No tasks found.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Assignee</th>
                    <th>Tags</th>
                    <th>Due</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tasks as $task)
                    <tr>
                        <td><a href="{{ route('projects.tasks.show', [$project, $task]) }}">{{ $task->title }}</a></td>
                        <td>{{ ucfirst(str_replace('_', ' ', $task->status)) }}</td>
                        <td>{{ ucfirst($task->priority) }}</td>
                        <td>{{ $task->assignee?->name ?? 'Unassigned' }}</td>
                        <td>
                            @foreach ($task->tags as $tag)
                                <span class="badge">{{ $tag->name }}</span>
                            @endforeach
                        </td>
                        <td>{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('projects.tasks.edit', [$project, $task]) }}" class="btn btn-sm btn-secondary">Edit</a>
                                <form action="{{ route('projects.tasks.destroy', [$project, $task]) }}" method="POST"
                                      onsubmit="return confirm('Delete this task?');">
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
    @endif
</div>
@endsection