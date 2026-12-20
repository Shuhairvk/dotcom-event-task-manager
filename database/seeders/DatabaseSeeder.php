<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 3 users (the first one is the test login)
        $test = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $users = User::factory(2)->create()->prepend($test);

        // 5 projects, owners picked from the 3 users
        // 2 projects always owned by the test user, 3 random = 5 total
        $projects = Project::factory(2)->create(['user_id' => $test->id])
        ->concat(Project::factory(3)->recycle($users)->create());

        // 30 tasks, only inside those 5 projects, assigned to those 3 users
        $tasks = Task::factory(30)->recycle($projects)->recycle($users)->create();

        // 6 tags
        $tags = collect(['Urgent', 'Design', 'Social Media', 'Venue', 'Content', 'Client'])
            ->map(fn ($name) => Tag::factory()->create(['name' => $name]));

        // 1 to 3 random tags on every task
        $tasks->each(function (Task $task) use ($tags) {
            $task->tags()->attach($tags->random(rand(1, 3))->pluck('id'));
        });
    }
}