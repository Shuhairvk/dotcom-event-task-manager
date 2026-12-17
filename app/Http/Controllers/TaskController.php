<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Arr;

class TaskController extends Controller
{
    public function create(Project $project)
    {
        $this->authorize('create', [Task::class, $project]);

        return view('tasks.create', [
            'project' => $project,
            'task' => new Task(),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function store(TaskRequest $request, Project $project)
    {
        $this->authorize('create', [Task::class, $project]);

        $data = $request->validated();

        // project_id is set by the relationship, not by user input
        $task = $project->tasks()->create(Arr::except($data, ['tags']));
        $task->tags()->sync($data['tags'] ?? []);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Task created successfully.');
    }

    public function show(Project $project, Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['assignee', 'tags']);

        return view('tasks.show', compact('project', 'task'));
    }

    public function edit(Project $project, Task $task)
    {
        $this->authorize('update', $task);

        $task->load('tags');

        return view('tasks.edit', [
            'project' => $project,
            'task' => $task,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function update(TaskRequest $request, Project $project, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validated();

        $task->update(Arr::except($data, ['tags']));
        $task->tags()->sync($data['tags'] ?? []); // removed tags are detached

        return redirect()->route('projects.tasks.show', [$project, $task])
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Project $project, Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete(); // soft delete

        return redirect()->route('projects.show', $project)
            ->with('success', 'Task deleted successfully.');
    }

    // Owner or assignee: status only
    public function updateStatus(UpdateTaskStatusRequest $request, Project $project, Task $task)
    {
        $this->authorize('updateStatus', $task);

        $task->update(['status' => $request->validated()['status']]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $task->status]);
        }

        return back()->with('success', 'Status updated.');
    }
}
