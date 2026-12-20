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

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $assignee;
    private User $stranger;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->assignee = User::factory()->create(['email' => 'assignee@example.com']);
        $this->stranger = User::factory()->create();
        $this->project = Project::factory()->create(['user_id' => $this->owner->id]);
    }

    private function makeTask(array $attributes = []): Task
    {
        return Task::factory()->create(array_merge([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignee->id,
            'status' => 'todo',
            'priority' => 'medium',
        ], $attributes));
    }

    private function url(string $suffix = ''): string
    {
        return "/api/v1/projects/{$this->project->id}/tasks" . $suffix;
    }

    private function taskUrl(Task $task, string $suffix = ''): string
    {
        return $this->url("/{$task->id}") . $suffix;
    }

    public function test_owner_can_list_the_project_tasks(): void
    {
        $tag = Tag::factory()->create(['name' => 'Design']);
        $task = $this->makeTask(['title' => 'Design the invitation']);
        $task->tags()->attach($tag->id);

        Sanctum::actingAs($this->owner);

        $this->getJson($this->url())
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'project_id', 'title', 'status', 'priority', 'due_date', 'assignee', 'tags']],
                'links',
                'meta',
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Design the invitation')
            ->assertJsonPath('data.0.tags.0.name', 'Design');
    }

    public function test_task_list_can_be_filtered(): void
    {
        $this->makeTask(['title' => 'Design invitation card', 'status' => 'todo', 'priority' => 'high']);
        $this->makeTask(['title' => 'Book venue', 'status' => 'done', 'priority' => 'low']);
        $this->makeTask(['title' => 'Print banners', 'status' => 'in_progress', 'priority' => 'medium']);

        Sanctum::actingAs($this->owner);

        $this->getJson($this->url('?status=done'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Book venue');

        $this->getJson($this->url('?priority=high'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Design invitation card');

        $this->getJson($this->url('?search=banner'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Print banners');

        $this->getJson($this->url())->assertJsonCount(3, 'data');
    }

    public function test_only_the_owner_can_list_the_project_tasks(): void
    {
        $this->makeTask();

        Sanctum::actingAs($this->stranger);
        $this->getJson($this->url())->assertForbidden();

        Sanctum::actingAs($this->assignee);
        $this->getJson($this->url())->assertForbidden();
    }

    public function test_owner_can_create_a_task_with_assignee_and_tags(): void
    {
        $bug = Tag::factory()->create(['name' => 'Bug']);
        $urgent = Tag::factory()->create(['name' => 'Urgent']);

        Sanctum::actingAs($this->owner);

        $this->postJson($this->url(), [
            'title' => 'Book the venue',
            'status' => 'todo',
            'priority' => 'high',
            'assigned_to' => $this->assignee->id,
            'tags' => [$bug->id, $urgent->id],
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Book the venue')
            ->assertJsonPath('data.status', 'todo')
            ->assertJsonPath('data.assignee.id', $this->assignee->id)
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonMissingPath('data.assignee.email');

        $task = Task::where('title', 'Book the venue')->firstOrFail();

        $this->assertEquals($this->project->id, $task->project_id);
        $this->assertEqualsCanonicalizing([$bug->id, $urgent->id], $task->tags->pluck('id')->all());
    }

    public static function invalidTasks(): array
    {
        return [
            'title missing' => [['title' => ''], 'title'],
            'invalid status' => [['status' => 'wrong'], 'status'],
            'invalid priority' => [['priority' => 'urgent'], 'priority'],
            'assignee does not exist' => [['assigned_to' => 99999], 'assigned_to'],
            'tag does not exist' => [['tags' => [99999]], 'tags.0'],
        ];
    }

    #[DataProvider('invalidTasks')]
    public function test_task_validation_returns_422(array $overrides, string $field): void
    {
        $data = array_merge(['title' => 'A task', 'status' => 'todo', 'priority' => 'low'], $overrides);

        Sanctum::actingAs($this->owner);

        $this->postJson($this->url(), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_only_the_owner_can_create_tasks(): void
    {
        $valid = ['title' => 'New task', 'status' => 'todo', 'priority' => 'low'];

        Sanctum::actingAs($this->stranger);
        $this->postJson($this->url(), $valid)->assertForbidden();

        Sanctum::actingAs($this->assignee);
        $this->postJson($this->url(), $valid)->assertForbidden();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_owner_and_assignee_can_view_a_task_but_a_stranger_cannot(): void
    {
        $task = $this->makeTask(['title' => 'Shared task']);

        Sanctum::actingAs($this->owner);
        $this->getJson($this->taskUrl($task))->assertOk()->assertJsonPath('data.title', 'Shared task');

        Sanctum::actingAs($this->assignee);
        $this->getJson($this->taskUrl($task))
            ->assertOk()
            ->assertJsonPath('data.title', 'Shared task')
            ->assertJsonPath('data.project.id', $this->project->id);

        Sanctum::actingAs($this->stranger);
        $this->getJson($this->taskUrl($task))->assertForbidden();
    }

    public function test_updating_a_task_replaces_its_tags(): void
    {
        $a = Tag::factory()->create(['name' => 'Design']);
        $b = Tag::factory()->create(['name' => 'Content']);
        $task = $this->makeTask();
        $task->tags()->attach([$a->id, $b->id]);

        Sanctum::actingAs($this->owner);

        $this->putJson($this->taskUrl($task), [
            'title' => 'Updated title',
            'status' => 'in_progress',
            'priority' => 'high',
            'assigned_to' => $this->assignee->id,
            'tags' => [$a->id],
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated title')
            ->assertJsonCount(1, 'data.tags');

        $this->assertEquals([$a->id], $task->fresh()->tags->pluck('id')->all());
    }

    public function test_put_without_tags_clears_the_tags(): void
    {
        $tag = Tag::factory()->create();
        $task = $this->makeTask();
        $task->tags()->attach($tag->id);

        Sanctum::actingAs($this->owner);

        $this->putJson($this->taskUrl($task), [
            'title' => $task->title,
            'status' => 'todo',
            'priority' => 'medium',
        ])->assertOk();

        $this->assertCount(0, $task->fresh()->tags);
    }

    public function test_assignee_and_stranger_cannot_update_or_delete_a_task(): void
    {
        $task = $this->makeTask(['title' => 'Original title']);
        $valid = ['title' => 'Hacked', 'status' => 'todo', 'priority' => 'low'];

        foreach ([$this->assignee, $this->stranger] as $user) {
            Sanctum::actingAs($user);

            $this->putJson($this->taskUrl($task), $valid)->assertForbidden();
            $this->deleteJson($this->taskUrl($task))->assertForbidden();
        }

        $this->assertSame('Original title', $task->fresh()->title);
        $this->assertNull($task->fresh()->deleted_at);
    }

    public function test_owner_can_delete_a_task_and_it_is_soft_deleted(): void
    {
        $task = $this->makeTask();

        Sanctum::actingAs($this->owner);

        $this->deleteJson($this->taskUrl($task))->assertNoContent();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_assignee_can_change_only_the_status(): void
    {
        $task = $this->makeTask(['title' => 'Original title']);

        Sanctum::actingAs($this->assignee);

        $this->patchJson($this->taskUrl($task, '/status'), [
            'status' => 'done',
            'title' => 'Hacked',
            'priority' => 'high',
        ])->assertOk()
            ->assertJsonPath('data.status', 'done');

        $fresh = $task->fresh();
        $this->assertSame('done', $fresh->status);
        $this->assertSame('Original title', $fresh->title);
        $this->assertSame('medium', $fresh->priority);
    }

    public function test_owner_can_also_change_the_status(): void
    {
        $task = $this->makeTask();

        Sanctum::actingAs($this->owner);

        $this->patchJson($this->taskUrl($task, '/status'), ['status' => 'in_progress'])->assertOk();

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_status_endpoint_rejects_strangers_and_invalid_values(): void
    {
        $task = $this->makeTask();

        Sanctum::actingAs($this->stranger);
        $this->patchJson($this->taskUrl($task, '/status'), ['status' => 'done'])->assertForbidden();

        Sanctum::actingAs($this->assignee);
        $this->patchJson($this->taskUrl($task, '/status'), ['status' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_a_task_cannot_be_reached_through_the_wrong_project(): void
    {
        $otherProject = Project::factory()->create(['user_id' => $this->owner->id]);
        $task = $this->makeTask();

        Sanctum::actingAs($this->owner);

        $this->getJson("/api/v1/projects/{$otherProject->id}/tasks/{$task->id}")
            ->assertNotFound()
            ->assertJson(['message' => 'Resource not found.']);
    }
}