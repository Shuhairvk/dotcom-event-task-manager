<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;

class MyTaskController extends Controller
{
    // Blade page that mounts the React app
    public function index()
    {
        return view('my-tasks.index');
    }

    // JSON endpoint used by React
    public function data(Request $request)
    {
        $tasks = $request->user()->assignedTasks()
            ->with(['project:id,name', 'tags'])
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
            ->paginate(10);

        return TaskResource::collection($tasks);
    }
}