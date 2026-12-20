<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class TaskController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $tasks = $project->tasks()
            ->with(['assignee:id,name', 'tags'])
            ->when(
                in_array($request->query('status'), Task::STATUSES),
                fn ($q) => $q->where('status', $request->query('status'))
            )
            ->when(
                in_array($request->query('priority'), Task::PRIORITIES),
                fn ($q) => $q->where('priority', $request->query('priority'))
            )
            ->when(
                $request->filled('search'),
                fn ($q) => $q->where('title', 'like', '%' . $request->query('search') . '%')
            )
            ->latest()
            ->paginate(min(max($request->integer('per_page', 10), 1), 50));

        return TaskResource::collection($tasks);
    }

    public function store(TaskRequest $request, Project $project)
    {
        $this->authorize('create', [Task::class, $project]);

        $data = $request->validated();

        $task = $project->tasks()->create(Arr::except($data, ['tags']));
        $task->tags()->sync($data['tags'] ?? []);

        return new TaskResource($task->load(['assignee:id,name', 'tags']));
    }

    public function show(Project $project, Task $task)
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load(['project:id,name', 'assignee:id,name', 'tags']));
    }

    // PUT replaces the task, so "tags" lists ALL tags the task should have
    public function update(TaskRequest $request, Project $project, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validated();

        $task->update(Arr::except($data, ['tags']));
        $task->tags()->sync($data['tags'] ?? []);

        return new TaskResource($task->load(['assignee:id,name', 'tags']));
    }

    public function destroy(Project $project, Task $task): Response
    {
        $this->authorize('delete', $task);

        $task->delete(); // soft delete

        return response()->noContent();
    }

    // Owner or assignee: status only
    public function updateStatus(UpdateTaskStatusRequest $request, Project $project, Task $task)
    {
        $this->authorize('updateStatus', $task);

        $task->update(['status' => $request->validated()['status']]);

        return new TaskResource($task->load(['project:id,name', 'assignee:id,name', 'tags']));
    }
}