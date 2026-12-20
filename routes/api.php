<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {

    // Public
    Route::post('register', [V1\AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [V1\AuthController::class, 'login'])->middleware('throttle:5,1');

    // Needs a Sanctum token (or the browser session for our own React page)
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('logout', [V1\AuthController::class, 'logout']);
        Route::get('me', [V1\AuthController::class, 'me']);
        Route::get('dashboard', V1\DashboardController::class);
        Route::get('users', [V1\UserController::class, 'index']);
        Route::get('my-tasks', [V1\MyTaskController::class, 'index']);

        Route::apiResource('projects', V1\ProjectController::class);
        Route::apiResource('projects.tasks', V1\TaskController::class)->scoped();
        Route::patch('projects/{project}/tasks/{task}/status', [V1\TaskController::class, 'updateStatus'])
            ->scopeBindings();

        Route::apiResource('tags', V1\TagController::class);
    });
});