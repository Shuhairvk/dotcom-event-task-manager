<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_my_projects_with_task_counts(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = Project::factory()->create(['user_id' => $user->id, 'name' => 'My Project']);
        Project::factory()->create(['user_id' => $other->id, 'name' => 'Not Mine']);

        Task::factory()->count(3)->create(['project_id' => $mine->id, 'assigned_to' => null, 'status' => 'todo']);
        Task::factory()->count(2)->create(['project_id' => $mine->id, 'assigned_to' => null, 'status' => 'done']);

        $this->actingAs($user)->get('/projects')
            ->assertOk()
            ->assertSee('My Project')
            ->assertDontSee('Not Mine')
            ->assertViewHas('projects', function ($projects) {
                $project = $projects->first();

                return (int) $project->tasks_count === 5 && (int) $project->done_tasks_count === 2;
            });
    }

    public function test_projects_are_paginated_ten_per_page(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(12)->create(['user_id' => $user->id]);

        $this->actingAs($user)->get('/projects')
            ->assertViewHas('projects', fn ($p) => $p->count() === 10 && $p->total() === 12);

        $this->actingAs($user)->get('/projects?page=2')
            ->assertViewHas('projects', fn ($p) => $p->count() === 2);
    }

    public function test_user_can_create_a_project(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/projects', [
            'name' => 'Gala Night',
            'description' => 'Corporate gala evening',
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('projects', ['name' => 'Gala Night', 'user_id' => $user->id]);
    }

    public function test_the_owner_cannot_be_forged_through_the_form(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/projects', ['name' => 'Mine', 'user_id' => $other->id]);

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
    public function test_project_validation(array $data, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/projects', $data)
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_owner_can_update_a_project(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->put("/projects/{$project->id}", ['name' => 'Renamed project'])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Renamed project']);
    }

    public function test_a_stranger_gets_403_on_every_project_action(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id, 'name' => 'Private']);

        $this->actingAs($stranger);

        $this->get("/projects/{$project->id}")->assertForbidden();
        $this->get("/projects/{$project->id}/edit")->assertForbidden();
        $this->put("/projects/{$project->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->delete("/projects/{$project->id}")->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Private']);
    }

    public function test_deleting_a_project_deletes_its_tasks(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);

        $this->actingAs($owner)->delete("/projects/{$project->id}")
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_project_page_filters_tasks_by_status(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null, 'status' => 'todo']);
        Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null, 'status' => 'done']);

        $this->actingAs($owner)->get("/projects/{$project->id}?status=done")
            ->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => $tasks->count() === 1 && $tasks->first()->status === 'done');
    }
}