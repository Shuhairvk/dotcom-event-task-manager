<?php

namespace App\Http\Controllers;

class MyTaskController extends Controller
{
    // Blade page that mounts the React app. Data comes from /api/v1/my-tasks
    public function index()
    {
        return view('my-tasks.index');
    }
}