<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement([
                'Dubai Food Festival Launch',
                'Mall Pop-up Brand Activation',
                'Ramadan Social Media Campaign',
                'Product Launch Livestream',
                'Corporate Gala Evening',
                'Influencer Collaboration Series',
                'Studio Shoot Week',
                'Expo Booth Design',
                'Google Ads Q1 Campaign',
                'Wedding Expo Promotion',
            ]),
            'description' => fake()->optional()->randomElement([
                'Plan, promote and run the event from venue booking to post-event report.',
                'Creative and media content for the client campaign across all channels.',
                'On-site setup, guest management and live coverage for the day.',
                'Digital campaign with weekly reporting to the client.',
            ]),
            'deadline' => fake()->optional()->dateTimeBetween('+1 day', '+3 months'),
        ];
    }
}