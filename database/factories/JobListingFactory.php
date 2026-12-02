<?php

namespace Database\Factories;

use App\Models\JobListing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobListing>
 */
class JobListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->jobTitle(),
            'department' => fake()->randomElement(['Store', 'Kitchen', 'Delivery', 'Office']),
            'location' => fake()->city(),
            'employment_type' => fake()->randomElement(array_keys(JobListing::EMPLOYMENT_TYPES)),
            'salary' => null,
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'requirements' => fake()->paragraph(),
            'closes_on' => null,
            'status' => JobListing::STATUS_OPEN,
        ];
    }

    public function filled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => JobListing::STATUS_FILLED]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => JobListing::STATUS_CLOSED]);
    }
}
