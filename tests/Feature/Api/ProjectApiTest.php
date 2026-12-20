<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_only_my_projects_with_counts(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = Project::factory()->create(['user_id' => $user->id, 'name' => 'My Project']);
        Project::factory()->create(['user_id' => $other->id, 'name' => 'Not Mine']);

        Task::factory()->count(3)->create(['project_id' => $mine->id, 'assigned_to' => null, 'status' => 'todo']);
        Task::factory()->count(2)->create(['project_id' => $mine->id, 'assigned_to' => null, 'status' => 'done']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'name', 'description', 'deadline', 'tasks_count', 'done_tasks_count', 'created_at']],
                'links',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'My Project')
            ->assertJsonPath('data.0.tasks_count', fn ($value) => (int) $value === 5)
            ->assertJsonPath('data.0.done_tasks_count', fn ($value) => (int) $value === 2)
            ->assertJsonMissing(['name' => 'Not Mine']);
    }

    public function test_index_is_paginated_and_per_page_is_capped(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(12)->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/projects')
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', fn ($value) => (int) $value === 12);

        $this->getJson('/api/v1/projects?page=2')->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/projects?per_page=5')->assertJsonCount(5, 'data');

        $this->getJson('/api/v1/projects?per_page=1000')
            ->assertJsonPath('meta.per_page', fn ($value) => (int) $value === 50);
    }

    public function test_user_can_create_a_project(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/projects', [
            'name' => 'Gala Night',
            'description' => 'Corporate gala evening',
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Gala Night');

        $this->assertDatabaseHas('projects', ['name' => 'Gala Night', 'user_id' => $user->id]);
    }

    public function test_the_owner_cannot_be_forged_through_the_api(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/projects', ['name' => 'Mine', 'user_id' => $other->id])->assertCreated();

        $this->assertDatabaseHas('projects', ['name' => 'Mine', 'user_id' => $user->id]);
    }

    public static function invalidProjects(): array
    {
        return [
            'name missing' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 151)], 'name'],
            'deadline in the past' => [['name' => 'Valid name', 'deadline' => '2020-01-01'], 'deadline'],
        ];
    }

    #[DataProvider('invalidProjects')]
    public function test_project_validation_returns_422(array $data, string $field): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/projects', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_show_returns_the_project_with_its_tasks(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create(['email' => 'private@example.com']);
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $tag = Tag::factory()->create(['name' => 'Venue']);

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $assignee->id,
            'title' => 'Book the venue',
        ]);
        $task->tags()->attach($tag->id);

        Sanctum::actingAs($owner);

        $this->getJson("/api/v1/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonPath('data.owner.id', $owner->id)
            ->assertJsonPath('data.tasks.0.title', 'Book the venue')
            ->assertJsonPath('data.tasks.0.assignee.name', $assignee->name)
            ->assertJsonPath('data.tasks.0.tags.0.name', 'Venue')
            ->assertJsonMissingPath('data.tasks.0.assignee.email'); // the assignee's email is never exposed
    }

    public function test_owner_can_update_a_project(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($owner);

        $this->putJson("/api/v1/projects/{$project->id}", ['name' => 'Renamed project'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed project');

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Renamed project']);
    }

    public function test_owner_can_delete_a_project_and_its_tasks_go_with_it(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/v1/projects/{$project->id}")->assertNoContent();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_a_stranger_gets_403_json_on_every_project_endpoint(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id, 'name' => 'Private']);

        Sanctum::actingAs($stranger);

        $this->getJson("/api/v1/projects/{$project->id}")->assertForbidden();
        $this->putJson("/api/v1/projects/{$project->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->deleteJson("/api/v1/projects/{$project->id}")->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Private']);
    }

    public function test_a_missing_project_returns_404_json(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/projects/99999')
            ->assertNotFound()
            ->assertJson(['message' => 'Resource not found.']);
    }
}