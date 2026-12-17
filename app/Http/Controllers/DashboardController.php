<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        return view('dashboard', [
            'projectsCount' => $user->projects()->count(),
            'assignedCount' => $user->assignedTasks()->count(),
            'openCount' => $user->assignedTasks()
                ->whereIn('status', ['todo', 'in_progress'])
                ->count(),
        ]);
    }
}