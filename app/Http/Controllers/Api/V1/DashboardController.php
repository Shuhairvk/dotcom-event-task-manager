<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'projects_count' => $user->projects()->count(),
            'assigned_tasks_count' => $user->assignedTasks()->count(),
            'open_tasks_count' => $user->assignedTasks()
                ->whereIn('status', ['todo', 'in_progress'])
                ->count(),
        ]]);
    }
}