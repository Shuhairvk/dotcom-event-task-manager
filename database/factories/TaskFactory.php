<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'assigned_to' => User::factory(),
            'title' => fake()->randomElement([
                'Book venue and confirm the date',
                'Design the invitation card',
                'Prepare the social media calendar',
                'Confirm the catering menu',
                'Brief the photographer',
                'Write the press release',
                'Set up the ticketing page',
                'Approve sponsor logos',
                'Test sound and lighting',
                'Send the email campaign',
                'Create Instagram reels',
                'Collect the guest list',
                'Print banners and signage',
                'Book the studio slot',
                'Review the ad creatives',
            ]),
            'description' => fake()->optional()->randomElement([
                'Needs client approval before it goes ahead.',
                'Coordinate with the vendor and confirm by email.',
                'Share the final version with the team in the group chat.',
            ]),
            'status' => fake()->randomElement(Task::STATUSES),
            'priority' => fake()->randomElement(Task::PRIORITIES),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+2 months'),
        ];
    }
}