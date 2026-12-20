<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskTest extends TestCase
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
        $this->assignee = User::factory()->create();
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

    private function tasksUrl(string $suffix = ''): string
    {
        return "/projects/{$this->project->id}/tasks" . $suffix;
    }

    private function taskUrl(Task $task, string $suffix = ''): string
    {
        return $this->tasksUrl("/{$task->id}") . $suffix;
    }

    public function test_owner_can_open_the_create_form(): void
    {
        $this->actingAs($this->owner)->get($this->tasksUrl('/create'))->assertOk();
    }

    public function test_owner_can_create_a_task_with_assignee_and_tags(): void
    {
        $bug = Tag::factory()->create(['name' => 'Bug']);
        $urgent = Tag::factory()->create(['name' => 'Urgent']);

        $this->actingAs($this->owner)->post($this->tasksUrl(), [
            'title' => 'Book the venue',
            'status' => 'todo',
            'priority' => 'high',
            'assigned_to' => $this->assignee->id,
            'tags' => [$bug->id, $urgent->id],
        ])->assertRedirect(route('projects.show', $this->project))
            ->assertSessionHas('success');

        $task = Task::where('title', 'Book the venue')->firstOrFail();

        $this->assertEquals($this->project->id, $task->project_id);
        $this->assertEquals($this->assignee->id, $task->assigned_to);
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
    public function test_task_validation(array $overrides, string $field): void
    {
        $data = array_merge(['title' => 'A task', 'status' => 'todo', 'priority' => 'low'], $overrides);

        $this->actingAs($this->owner)->post($this->tasksUrl(), $data)->assertSessionHasErrors($field);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_editing_a_task_detaches_the_removed_tags(): void
    {
        $a = Tag::factory()->create(['name' => 'Design']);
        $b = Tag::factory()->create(['name' => 'Content']);
        $task = $this->makeTask();
        $task->tags()->attach([$a->id, $b->id]);

        $this->actingAs($this->owner)->put($this->taskUrl($task), [
            'title' => $task->title,
            'status' => 'todo',
            'priority' => 'medium',
            'assigned_to' => $this->assignee->id,
            'tags' => [$a->id],
        ])->assertRedirect();

        $this->assertEquals([$a->id], $task->fresh()->tags->pluck('id')->all());
    }

    public function test_owner_can_delete_a_task_and_it_is_soft_deleted(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->owner)->delete($this->taskUrl($task))
            ->assertRedirect(route('projects.show', $this->project));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_a_stranger_cannot_use_the_task_pages(): void
    {
        $task = $this->makeTask();
        $valid = ['title' => 'New', 'status' => 'todo', 'priority' => 'low'];

        $this->actingAs($this->stranger);

        $this->get($this->tasksUrl('/create'))->assertForbidden();
        $this->post($this->tasksUrl(), $valid)->assertForbidden();
        $this->get($this->taskUrl($task))->assertForbidden();
        $this->get($this->taskUrl($task, '/edit'))->assertForbidden();
        $this->put($this->taskUrl($task), $valid)->assertForbidden();
        $this->delete($this->taskUrl($task))->assertForbidden();
        $this->patch($this->taskUrl($task, '/status'), ['status' => 'done'])->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_assignee_can_view_but_not_edit_or_delete(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->assignee);

        $this->get($this->taskUrl($task))
            ->assertOk()
            ->assertSee('Change status')
            ->assertDontSee($this->taskUrl($task, '/edit'));

        $this->get($this->taskUrl($task, '/edit'))->assertForbidden();
        $this->put($this->taskUrl($task), ['title' => 'Hacked', 'status' => 'todo', 'priority' => 'low'])->assertForbidden();
        $this->delete($this->taskUrl($task))->assertForbidden();

        $this->assertNotSame('Hacked', $task->fresh()->title);
    }

    public function test_assignee_can_change_only_the_status(): void
    {
        $task = $this->makeTask(['title' => 'Original title']);

        $this->actingAs($this->assignee)->patch($this->taskUrl($task, '/status'), [
            'status' => 'done',
            'title' => 'Hacked',
            'priority' => 'high',
        ])->assertRedirect();

        $fresh = $task->fresh();
        $this->assertSame('done', $fresh->status);
        $this->assertSame('Original title', $fresh->title);
        $this->assertSame('medium', $fresh->priority);
    }

    public function test_status_must_be_valid(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->assignee)
            ->patch($this->taskUrl($task, '/status'), ['status' => 'wrong'])
            ->assertSessionHasErrors('status');

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_assignee_cannot_open_the_project(): void
    {
        $this->makeTask();

        $this->actingAs($this->assignee)->get("/projects/{$this->project->id}")->assertForbidden();
    }

    public function test_a_task_cannot_be_opened_through_the_wrong_project(): void
    {
        $otherProject = Project::factory()->create(['user_id' => $this->owner->id]);
        $task = $this->makeTask();

        $this->actingAs($this->owner)
            ->get("/projects/{$otherProject->id}/tasks/{$task->id}")
            ->assertNotFound();
    }

    public function test_my_tasks_page_loads_the_react_mount_point(): void
    {
        $this->actingAs($this->assignee)->get('/my-tasks')
            ->assertOk()
            ->assertSee('my-tasks-app', false);
    }
}