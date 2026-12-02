<?php

namespace Database\Factories;

use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_listing_id' => JobListing::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+44 7### ######'),
            'cover_letter' => fake()->paragraph(),
            'resume_path' => 'job-applications/'.fake()->uuid().'.pdf',
            'resume_name' => 'cv.pdf',
            'status' => JobApplication::STATUS_NEW,
        ];
    }
}
