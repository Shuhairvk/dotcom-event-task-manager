<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_the_three_counters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // my projects: 2 (the other user's project must not count)
        Project::factory()->count(2)->create(['user_id' => $user->id]);
        $othersProject = Project::factory()->create(['user_id' => $other->id]);

        // tasks assigned to me: 3, of which 2 are open
        foreach (['todo', 'in_progress', 'done'] as $status) {
            Task::factory()->create([
                'project_id' => $othersProject->id,
                'assigned_to' => $user->id,
                'status' => $status,
            ]);
        }

        // a task assigned to somebody else must not count
        Task::factory()->create([
            'project_id' => $othersProject->id,
            'assigned_to' => $other->id,
            'status' => 'todo',
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('projectsCount', 2)
            ->assertViewHas('assignedCount', 3)
            ->assertViewHas('openCount', 2);
    }
}