<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyTaskController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskController;
use App\Models\Project;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('projects', ProjectController::class);

    // /projects/{project}/tasks shows the tasks on the project page
    Route::get('projects/{project}/tasks', fn (Project $project) => redirect()->route('projects.show', $project))
        ->name('projects.tasks.index');

    // Nested task routes: /projects/{project}/tasks/{task}
    // scoped() makes sure the task really belongs to that project
    Route::resource('projects.tasks', TaskController::class)->except(['index'])->scoped();

    Route::patch('projects/{project}/tasks/{task}/status', [TaskController::class, 'updateStatus'])
        ->name('projects.tasks.status')
        ->scopeBindings();

    Route::get('/my-tasks', [MyTaskController::class, 'index'])->name('my-tasks');
    // Route::get('/my-tasks/data', [MyTaskController::class, 'data'])->name('my-tasks.data');

    Route::resource('tags', TagController::class)->except(['show', 'create']);
});