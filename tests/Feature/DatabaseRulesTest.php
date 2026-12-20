<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_many_tasks_through_projects(): void
    {
        $owner = User::factory()->create();
        $p1 = Project::factory()->create(['user_id' => $owner->id]);
        $p2 = Project::factory()->create(['user_id' => $owner->id]);
        $otherProject = Project::factory()->create();

        Task::factory()->count(2)->create(['project_id' => $p1->id, 'assigned_to' => null]);
        Task::factory()->create(['project_id' => $p2->id, 'assigned_to' => null]);
        Task::factory()->create(['project_id' => $otherProject->id, 'assigned_to' => null]);

        $this->assertCount(3, $owner->tasks);
    }

    public function test_deleting_a_user_keeps_their_tasks_and_nulls_the_assignee(): void
    {
        $assignee = User::factory()->create();
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => $assignee->id]);

        $assignee->delete();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'assigned_to' => null]);
    }

    public function test_deleting_a_project_cascades_to_tasks_and_tag_links(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $tag = Tag::factory()->create();
        $task->tags()->attach($tag->id);

        $project->delete();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertDatabaseMissing('tag_task', ['task_id' => $task->id]);
        $this->assertDatabaseHas('tags', ['id' => $tag->id]); // the tag itself stays
    }

    public function test_the_same_tag_cannot_be_attached_twice(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);
        $tag = Tag::factory()->create();

        $task->tags()->attach($tag->id);

        $this->expectException(QueryException::class);

        $task->tags()->attach($tag->id);
    }

    public function test_tasks_use_soft_deletes(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => null]);

        $task->delete();

        $this->assertNull(Task::find($task->id));
        $this->assertNotNull(Task::withTrashed()->find($task->id));
    }

    public function test_seeder_builds_the_expected_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(5, Project::count());
        $this->assertSame(30, Task::count());
        $this->assertSame(6, Tag::count());
        $this->assertGreaterThan(0, DB::table('tag_task')->count());

        $test = User::where('email', 'test@example.com')->first();

        $this->assertNotNull($test, 'The seeder must create test@example.com');
        $this->assertGreaterThanOrEqual(
            2,
            $test->projects()->count(),
            'The test user should own at least 2 projects (see the seeder change)'
        );
    }
}