<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_policy(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($owner->can($ability, $project), "owner / {$ability}");
            $this->assertFalse($stranger->can($ability, $project), "stranger / {$ability}");
        }

        // anyone logged in can create projects
        $this->assertTrue($stranger->can('create', Project::class));
    }

    public function test_task_policy(): void
    {
        $users = [
            'owner' => User::factory()->create(),
            'assignee' => User::factory()->create(),
            'stranger' => User::factory()->create(),
        ];

        $project = Project::factory()->create(['user_id' => $users['owner']->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $users['assignee']->id,
        ]);

        $expected = [
            'owner' => ['view' => true, 'update' => true, 'delete' => true, 'updateStatus' => true],
            'assignee' => ['view' => true, 'update' => false, 'delete' => false, 'updateStatus' => true],
            'stranger' => ['view' => false, 'update' => false, 'delete' => false, 'updateStatus' => false],
        ];

        foreach ($expected as $role => $abilities) {
            foreach ($abilities as $ability => $allowed) {
                $this->assertSame($allowed, $users[$role]->can($ability, $task), "{$role} / {$ability}");
            }
        }

        // only the project owner can add tasks to the project
        $this->assertTrue($users['owner']->can('create', [Task::class, $project]));
        $this->assertFalse($users['assignee']->can('create', [Task::class, $project]));
        $this->assertFalse($users['stranger']->can('create', [Task::class, $project]));
    }
}