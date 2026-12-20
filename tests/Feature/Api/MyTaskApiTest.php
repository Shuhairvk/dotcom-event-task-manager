<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MyTaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;
    private User $owner;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create();
        $this->owner = User::factory()->create();
        $this->project = Project::factory()->create(['user_id' => $this->owner->id, 'name' => 'Expo Booth Design']);
    }

    private function makeTask(array $attributes = []): Task
    {
        return Task::factory()->create(array_merge([
            'project_id' => $this->project->id,
            'assigned_to' => $this->me->id,
            'status' => 'todo',
            'priority' => 'medium',
        ], $attributes));
    }

    public function test_returns_only_tasks_assigned_to_me_across_projects(): void
    {
        $otherProject = Project::factory()->create(['user_id' => $this->owner->id, 'name' => 'Gala Night']);
        $tag = Tag::factory()->create(['name' => 'Client']);

        $first = $this->makeTask(['title' => 'Mine in project one']);
        $first->tags()->attach($tag->id);
        $this->makeTask(['title' => 'Mine in project two', 'project_id' => $otherProject->id]);
        $this->makeTask(['title' => 'Someone elses', 'assigned_to' => $this->owner->id]);
        $this->makeTask(['title' => 'Unassigned', 'assigned_to' => null]);

        Sanctum::actingAs($this->me);

        $this->getJson('/api/v1/my-tasks')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'project_id', 'title', 'status', 'priority', 'due_date', 'project' => ['id', 'name'], 'tags']],
                'links',
                'meta',
            ])
            ->assertJsonMissing(['title' => 'Someone elses'])
            ->assertJsonMissing(['title' => 'Unassigned'])
            ->assertJsonMissingPath('data.0.assignee');
    }

    public function test_it_includes_the_project_name_and_tags(): void
    {
        $tag = Tag::factory()->create(['name' => 'Client']);
        $task = $this->makeTask(['title' => 'Check the booth']);
        $task->tags()->attach($tag->id);

        Sanctum::actingAs($this->me);

        $this->getJson('/api/v1/my-tasks')
            ->assertJsonPath('data.0.project.name', 'Expo Booth Design')
            ->assertJsonPath('data.0.tags.0.name', 'Client');
    }

    public function test_filters_by_status_priority_and_search(): void
    {
        $this->makeTask(['title' => 'Design invitation card', 'status' => 'todo', 'priority' => 'high']);
        $this->makeTask(['title' => 'Book venue', 'status' => 'done', 'priority' => 'low']);
        $this->makeTask(['title' => 'Print banners', 'status' => 'in_progress', 'priority' => 'high']);

        Sanctum::actingAs($this->me);

        $this->getJson('/api/v1/my-tasks?status=done')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Book venue');

        $this->getJson('/api/v1/my-tasks?priority=high')->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/my-tasks?search=banner')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Print banners');

        $this->getJson('/api/v1/my-tasks?priority=high&status=in_progress')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Print banners');
    }

    public function test_an_invalid_filter_value_is_ignored(): void
    {
        $this->makeTask();
        $this->makeTask(['status' => 'done']);

        Sanctum::actingAs($this->me);

        $this->getJson('/api/v1/my-tasks?status=nonsense')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_results_are_paginated(): void
    {
        Task::factory()->count(12)->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->me->id,
        ]);

        Sanctum::actingAs($this->me);

        $this->getJson('/api/v1/my-tasks')
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', fn ($value) => (int) $value === 12)
            ->assertJsonPath('meta.last_page', fn ($value) => (int) $value === 2);

        $this->getJson('/api/v1/my-tasks?page=2')->assertJsonCount(2, 'data');
    }
}