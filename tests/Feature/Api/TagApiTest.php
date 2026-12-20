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

class TagApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_index_lists_tags_with_usage_counts(): void
    {
        $tag = Tag::factory()->create(['name' => 'Venue']);
        Tag::factory()->create(['name' => 'Design']);

        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $task->tags()->attach($tag->id);

        $this->getJson('/api/v1/tags')
            ->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'tasks_count']]])
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Design')   // ordered by name
            ->assertJsonPath('data.1.name', 'Venue')
            ->assertJsonPath('data.1.tasks_count', fn ($value) => (int) $value === 1);
    }

    public function test_show_returns_one_tag(): void
    {
        $tag = Tag::factory()->create(['name' => 'Urgent']);

        $this->getJson("/api/v1/tags/{$tag->id}")->assertOk()->assertJsonPath('data.name', 'Urgent');
    }

    public function test_user_can_create_a_tag(): void
    {
        $this->postJson('/api/v1/tags', ['name' => 'Social Media'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Social Media');

        $this->assertDatabaseHas('tags', ['name' => 'Social Media']);
    }

    public static function invalidTags(): array
    {
        return [
            'empty name' => [''],
            'name too long' => [str_repeat('a', 51)],
        ];
    }

    #[DataProvider('invalidTags')]
    public function test_tag_validation_returns_422(string $name): void
    {
        $this->postJson('/api/v1/tags', ['name' => $name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_duplicate_tag_name_returns_422(): void
    {
        Tag::factory()->create(['name' => 'Bug']);

        $this->postJson('/api/v1/tags', ['name' => 'Bug'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_user_can_rename_a_tag_and_keep_its_own_name(): void
    {
        $tag = Tag::factory()->create(['name' => 'Old name']);

        $this->putJson("/api/v1/tags/{$tag->id}", ['name' => 'New name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name');

        $this->putJson("/api/v1/tags/{$tag->id}", ['name' => 'New name'])->assertOk();
    }

    public function test_renaming_to_another_tags_name_returns_422(): void
    {
        Tag::factory()->create(['name' => 'Taken']);
        $tag = Tag::factory()->create(['name' => 'Free']);

        $this->putJson("/api/v1/tags/{$tag->id}", ['name' => 'Taken'])->assertUnprocessable();
    }

    public function test_deleting_a_tag_keeps_the_tasks(): void
    {
        $tag = Tag::factory()->create(['name' => 'Urgent']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $task->tags()->attach($tag->id);

        $this->deleteJson("/api/v1/tags/{$tag->id}")->assertNoContent();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('tag_task', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_a_missing_tag_returns_404(): void
    {
        $this->getJson('/api/v1/tags/99999')->assertNotFound();
    }
}