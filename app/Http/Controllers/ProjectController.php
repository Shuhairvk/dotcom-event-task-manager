<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        // withCount = total and done task counts in ONE query (no N+1)
        $projects = $request->user()->projects()
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
            ])
            ->latest()
            ->paginate(10);

        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        $this->authorize('create', Project::class);

        return view('projects.create', ['project' => new Project()]);
    }

    public function store(ProjectRequest $request)
    {
        $this->authorize('create', Project::class);

        // Owner is set through the relationship, never from user input
        $project = $request->user()->projects()->create($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created successfully.');
    }

    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $status = $request->query('status');

        $tasks = $project->tasks()
            ->with(['assignee', 'tags'])      // eager loading
            ->when(
                in_array($status, Task::STATUSES),
                fn ($q) => $q->where('status', $status)
            )
            ->latest()
            ->get();

        return view('projects.show', compact('project', 'tasks', 'status'));
    }

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        return view('projects.edit', compact('project'));
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete(); // DB cascade removes its tasks

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted successfully.');
    }
}