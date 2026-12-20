<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;

class MyTaskController extends Controller
{
    public function index(Request $request)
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
            ->paginate(min(max($request->integer('per_page', 10), 1), 50));

        return TaskResource::collection($tasks);
    }
}