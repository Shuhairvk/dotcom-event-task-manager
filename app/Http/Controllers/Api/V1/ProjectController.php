<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = $request->user()->projects()
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
            ])
            ->latest()
            ->paginate(min(max($request->integer('per_page', 10), 1), 50));

        return ProjectResource::collection($projects);
    }

    public function store(ProjectRequest $request)
    {
        $this->authorize('create', Project::class);

        // the owner comes from the logged-in user, never from the request body
        $project = $request->user()->projects()->create($request->validated());

        return new ProjectResource($project); // 201 because it was just created
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load(['owner:id,name', 'tasks.assignee:id,name', 'tasks.tags'])
            ->loadCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
            ]);

        return new ProjectResource($project);
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return new ProjectResource($project);
    }

    public function destroy(Project $project): Response
    {
        $this->authorize('delete', $project);

        $project->delete(); // tasks are removed by the database cascade

        return response()->noContent();
    }
}