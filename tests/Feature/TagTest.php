<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_index_lists_tags_with_usage_counts(): void
    {
        $tag = Tag::factory()->create(['name' => 'Venue']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $task->tags()->attach($tag->id);

        $this->actingAs($this->user)->get('/tags')
            ->assertOk()
            ->assertSee('Venue')
            ->assertViewHas('tags', fn ($tags) => (int) $tags->first()->tasks_count === 1);
    }

    public function test_user_can_create_a_tag(): void
    {
        $this->actingAs($this->user)->post('/tags', ['name' => 'Social Media'])
            ->assertRedirect(route('tags.index'))
            ->assertSessionHas('success');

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
    public function test_tag_validation(string $name): void
    {
        $this->actingAs($this->user)->post('/tags', ['name' => $name])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_duplicate_tag_name_is_rejected(): void
    {
        Tag::factory()->create(['name' => 'Bug']);

        $this->actingAs($this->user)->post('/tags', ['name' => 'Bug'])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_edit_page_loads(): void
    {
        $tag = Tag::factory()->create(['name' => 'Design']);

        $this->actingAs($this->user)->get("/tags/{$tag->id}/edit")->assertOk()->assertSee('Design');
    }

    public function test_user_can_rename_a_tag(): void
    {
        $tag = Tag::factory()->create(['name' => 'Old name']);

        $this->actingAs($this->user)->put("/tags/{$tag->id}", ['name' => 'New name'])
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'New name']);
    }

    public function test_saving_a_tag_with_its_own_name_is_allowed(): void
    {
        $tag = Tag::factory()->create(['name' => 'Same name']);

        $this->actingAs($this->user)->put("/tags/{$tag->id}", ['name' => 'Same name'])
            ->assertSessionHasNoErrors();
    }

    public function test_renaming_to_another_tags_name_is_rejected(): void
    {
        Tag::factory()->create(['name' => 'Taken']);
        $tag = Tag::factory()->create(['name' => 'Free']);

        $this->actingAs($this->user)->put("/tags/{$tag->id}", ['name' => 'Taken'])
            ->assertSessionHasErrors('name');
    }

    public function test_deleting_a_tag_removes_it_from_tasks_but_keeps_the_tasks(): void
    {
        $tag = Tag::factory()->create(['name' => 'Urgent']);
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $task->tags()->attach($tag->id);

        $this->actingAs($this->user)->delete("/tags/{$tag->id}")
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('tag_task', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}