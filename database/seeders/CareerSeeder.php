<?php

namespace Database\Seeders;

use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Sample Careers data for local testing: a job in every state and applications in every status,
 * each with a small PDF CV that the admin can download. Safe to run more than once.
 */
class CareerSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            [
                'title' => 'Line Cook',
                'department' => 'Kitchen',
                'location' => 'London (on site)',
                'employment_type' => 'full_time',
                'salary' => '£13.50 per hour',
                'summary' => 'Cook our West African and Caribbean menu to order during lunch and dinner service.',
                'description' => "You will prepare and cook dishes from our menu, keep your station clean and help the kitchen run smoothly on busy nights.\n\nWe train you on every recipe.",
                'requirements' => "At least one year in a busy kitchen\nFood hygiene certificate (or willing to get one)\nAvailable on weekends",
                'closes_on' => now()->addMonth(),
                'status' => JobListing::STATUS_OPEN,
            ],
            [
                'title' => 'Delivery Driver',
                'department' => 'Delivery',
                'location' => 'London',
                'employment_type' => 'part_time',
                'salary' => '£12.00 per hour plus tips',
                'summary' => 'Deliver grocery and food orders to customers across our delivery areas.',
                'description' => 'You will collect packed orders from the store and deliver them on time, with a smile.',
                'requirements' => "Full UK driving licence\nGood knowledge of local roads",
                'closes_on' => null,
                'status' => JobListing::STATUS_OPEN,
            ],
            [
                'title' => 'Store Assistant',
                'department' => 'Store',
                'location' => 'London (on site)',
                'employment_type' => 'full_time',
                'salary' => null,
                'summary' => 'Stock shelves, help customers and keep the shop looking its best.',
                'description' => 'You will be the friendly face of our grocery store.',
                'requirements' => 'Experience in retail is a plus',
                'closes_on' => null,
                'status' => JobListing::STATUS_FILLED,
            ],
        ];

        foreach ($jobs as $job) {
            JobListing::query()->firstOrCreate(['title' => $job['title']], $job);
        }

        $lineCook = JobListing::query()->where('title', 'Line Cook')->firstOrFail();
        $driver = JobListing::query()->where('title', 'Delivery Driver')->firstOrFail();
        $storeAssistant = JobListing::query()->where('title', 'Store Assistant')->firstOrFail();

        $expired = JobListing::query()->firstOrCreate(['title' => 'Pastry Chef'], [
            'department' => 'Kitchen',
            'location' => 'London (on site)',
            'employment_type' => 'full_time',
            'salary' => '£28,000 a year',
            'summary' => 'Bake puff-puff, chin chin and our weekend cakes. Shows the "closing date passed" state.',
            'description' => 'You will run the pastry section and plan the weekly bakes.',
            'requirements' => "Pastry experience\nEarly starts",
            'closes_on' => now()->subWeek(),
            'status' => JobListing::STATUS_OPEN,
        ]);

        JobListing::query()->firstOrCreate(['title' => 'Seasonal Packer'], [
            'department' => 'Store',
            'location' => 'London',
            'employment_type' => 'contract',
            'summary' => 'Closed job: it is hidden from the careers page and only visible in the admin.',
            'description' => 'Packing hampers over the holiday season.',
            'status' => JobListing::STATUS_CLOSED,
        ]);

        JobListing::query()->firstOrCreate(['title' => 'Marketing Intern'], [
            'department' => 'Office',
            'location' => 'Remote',
            'employment_type' => 'internship',
            'salary' => '£1,200 a month',
            'summary' => 'Help us share our food on social media. An open job with no applications yet.',
            'description' => "You will plan posts, photograph new products and reply to comments.\n\nThree-month placement.",
            'requirements' => "Studying marketing or similar\nA good eye for photos",
            'closes_on' => now()->addWeeks(3),
            'status' => JobListing::STATUS_OPEN,
        ]);

        $applications = [
            [$lineCook, 'Ada', 'Obi', 'ada.obi@example.com', 'new'],
            [$lineCook, 'Kwame', 'Mensah', 'kwame.mensah@example.com', 'new'],
            [$lineCook, 'Grace', 'Adeyemi', 'grace.adeyemi@example.com', 'reviewing'],
            [$lineCook, 'Tunde', 'Bello', 'tunde.bello@example.com', 'shortlisted'],
            [$driver, 'Sam', 'Okafor', 'sam.okafor@example.com', 'new'],
            [$driver, 'Lerato', 'Dlamini', 'lerato.dlamini@example.com', 'rejected'],
            [$storeAssistant, 'Chidi', 'Eze', 'chidi.eze@example.com', 'hired'],
            [$storeAssistant, 'Amara', 'Nwosu', 'amara.nwosu@example.com', 'rejected'],
            [$expired, 'Fola', 'Ade', 'fola.ade@example.com', 'reviewing'],
        ];

        foreach ($applications as [$job, $firstName, $lastName, $email, $status]) {
            $this->seedApplication($job, $firstName, $lastName, $email, $status);
        }

        $testUser = User::query()->where('email', 'test@example.com')->first();
        if ($testUser) {
            $this->seedApplication($driver, 'Test', 'User', $testUser->email, 'new', $testUser);
        }
    }

    private function seedApplication(JobListing $job, string $firstName, string $lastName, string $email, string $status, ?User $user = null): void
    {
        $existing = $job->applications()->where('email', $email)->exists();
        if ($existing) {
            return;
        }

        $resumeName = strtolower($firstName.'-'.$lastName).'-cv.pdf';
        $resumePath = 'job-applications/demo-'.$job->id.'-'.$resumeName;
        Storage::disk(JobApplication::RESUME_DISK)->put($resumePath, $this->pdf($firstName.' '.$lastName, $job->title));

        $job->applications()->create([
            'user_id' => $user?->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => fake()->numerify('+44 7700 9#####'),
            'cover_letter' => "Hello,\n\nI would love to join your team as a {$job->title}. ".fake()->paragraph(4)."\n\nKind regards,\n{$firstName}",
            'resume_path' => $resumePath,
            'resume_name' => $resumeName,
            'status' => $status,
        ]);
    }

    /**
     * A one-page PDF so the admin "Download CV" link opens a real document.
     */
    private function pdf(string $name, string $jobTitle): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], "Curriculum Vitae - {$name} - applying for {$jobTitle}");
        $stream = "BT /F1 16 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }
}
