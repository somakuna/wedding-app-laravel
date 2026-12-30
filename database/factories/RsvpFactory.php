<?php

namespace Database\Factories;

use App\Models\Rsvp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Rsvp> */
class RsvpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_token' => (string) Str::uuid(),
            'contact_first_name' => fake()->firstName(),
            'contact_last_name' => fake()->lastName(),
            'attending' => true,
            'needs_room' => false,
            'room_guests' => null,
            'submitted_at' => now(),
        ];
    }

    public function declined(): static
    {
        return $this->state(['attending' => false]);
    }
}
