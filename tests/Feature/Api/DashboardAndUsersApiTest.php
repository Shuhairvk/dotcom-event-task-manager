<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAndUsersApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_the_three_counters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Project::factory()->count(2)->create(['user_id' => $user->id]);
        $othersProject = Project::factory()->create(['user_id' => $other->id]);

        foreach (['todo', 'in_progress', 'done'] as $status) {
            Task::factory()->create([
                'project_id' => $othersProject->id,
                'assigned_to' => $user->id,
                'status' => $status,
            ]);
        }

        Task::factory()->create(['project_id' => $othersProject->id, 'assigned_to' => $other->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.projects_count', 2)
            ->assertJsonPath('data.assigned_tasks_count', 3)
            ->assertJsonPath('data.open_tasks_count', 2);
    }

    public function test_users_endpoint_returns_only_ids_and_names(): void
    {
        $me = User::factory()->create(['email' => 'private@example.com', 'phone' => '0501234567']);
        User::factory()->count(2)->create();

        Sanctum::actingAs($me);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => ['*' => ['id', 'name']]])
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.phone')
            ->assertJsonMissing(['email' => 'private@example.com']);
    }
}