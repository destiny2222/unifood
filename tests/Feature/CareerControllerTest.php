<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\User;
use App\Notifications\JobApplicationConfirmation;
use App\Notifications\JobApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerControllerTest extends TestCase
{
    use RefreshDatabase;

    private const RECAPTCHA_URL = 'www.google.com/recaptcha/api/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake('local');
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationForm(array $overrides = []): array
    {
        return [
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'email' => 'ada@example.com',
            'phone' => '+44 7700 900123',
            'cover_letter' => 'I have cooked in busy kitchens for five years.',
            'resume' => UploadedFile::fake()->create('ada-cv.pdf', 200, 'application/pdf'),
            'g-recaptcha-response' => 'valid-token',
            ...$overrides,
        ];
    }

    public function test_index_lists_open_jobs_before_filled_ones_and_hides_closed_jobs(): void
    {
        JobListing::factory()->filled()->create(['title' => 'Store Assistant']);
        JobListing::factory()->create(['title' => 'Line Cook']);
        JobListing::factory()->closed()->create(['title' => 'Old Vacancy']);

        $this->get(route('frontend.careers.index'))
            ->assertOk()
            ->assertSeeInOrder(['Line Cook', 'Hiring now', 'Store Assistant', 'Position filled'])
            ->assertDontSee('Old Vacancy');
    }

    public function test_open_job_shows_the_application_form_with_recaptcha(): void
    {
        config(['captcha.sitekey' => 'test-site-key']);
        $job = JobListing::factory()->create(['requirements' => "Food hygiene certificate\nWeekend work"]);

        $this->get(route('frontend.careers.show', $job))
            ->assertOk()
            ->assertSee('Apply for this job')
            ->assertSee('Food hygiene certificate')
            ->assertSee('data-sitekey="test-site-key"', false);
    }

    public function test_filled_job_is_shown_as_taken_without_a_form(): void
    {
        $job = JobListing::factory()->filled()->create();

        $this->get(route('frontend.careers.show', $job))
            ->assertOk()
            ->assertSee('This position has been filled')
            ->assertDontSee('Apply for this job');
    }

    public function test_job_past_its_closing_date_does_not_show_the_form(): void
    {
        $job = JobListing::factory()->create(['closes_on' => now()->subDay()]);

        $this->get(route('frontend.careers.show', $job))
            ->assertOk()
            ->assertSee('Applications are closed')
            ->assertDontSee('Apply for this job');
    }

    public function test_closed_job_is_not_found(): void
    {
        $job = JobListing::factory()->closed()->create();

        $this->get(route('frontend.careers.show', $job))->assertNotFound();
    }

    public function test_application_is_saved_with_the_cv_and_admins_are_notified(): void
    {
        config(['mail.careers_address' => null]);
        Notification::fake();
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'phone' => '0123', 'password' => Hash::make('password')]);
        $user = User::factory()->create();
        $job = JobListing::factory()->create();

        $this->actingAs($user)->post(route('frontend.careers.apply', $job), $this->applicationForm())
            ->assertRedirect(route('frontend.careers.show', $job))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $application = JobApplication::sole();
        $this->assertSame($job->id, $application->job_listing_id);
        $this->assertSame($user->id, $application->user_id);
        $this->assertSame('ada-cv.pdf', $application->resume_name);
        $this->assertSame(JobApplication::STATUS_NEW, $application->status);
        Storage::disk('local')->assertExists($application->resume_path);
        Http::assertSent(fn ($request) => $request['response'] === 'valid-token');
        Notification::assertSentTo($admin, JobApplicationReceived::class);
        Notification::assertSentOnDemand(
            JobApplicationConfirmation::class,
            fn ($notification, $channels, $notifiable) => array_key_exists('ada@example.com', $notifiable->routes['mail']),
        );
    }

    public function test_application_goes_only_to_the_careers_address_when_one_is_set(): void
    {
        config(['mail.careers_address' => 'careers@example.com']);
        Notification::fake();
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'phone' => '0123', 'password' => Hash::make('password')]);
        $job = JobListing::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('frontend.careers.apply', $job), $this->applicationForm());

        Notification::assertSentOnDemand(
            JobApplicationReceived::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'careers@example.com',
        );
        Notification::assertNotSentTo($admin, JobApplicationReceived::class);
    }

    public function test_application_is_rejected_when_google_says_the_recaptcha_is_invalid(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => false])]);
        $job = JobListing::factory()->create();

        $this->post(route('frontend.careers.apply', $job), $this->applicationForm())
            ->assertSessionHasErrorsIn('application', ['g-recaptcha-response' => 'Please confirm you are not a robot.']);

        $this->assertSame(0, JobApplication::count());
    }

    public function test_application_without_a_recaptcha_token_is_rejected_without_calling_google(): void
    {
        $job = JobListing::factory()->create();

        $this->post(route('frontend.careers.apply', $job), $this->applicationForm(['g-recaptcha-response' => '']))
            ->assertSessionHasErrorsIn('application', ['g-recaptcha-response']);

        $this->assertSame(0, JobApplication::count());
        Http::assertNothingSent();
    }

    public function test_filled_job_refuses_applications(): void
    {
        $job = JobListing::factory()->filled()->create();

        $this->post(route('frontend.careers.apply', $job), $this->applicationForm())
            ->assertSessionHasErrorsIn('application', ['job' => 'This position is no longer accepting applications.']);

        $this->assertSame(0, JobApplication::count());
    }

    public function test_same_email_cannot_apply_twice_for_the_same_job(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);
        $job = JobListing::factory()->create();
        JobApplication::factory()->for($job)->create(['email' => 'ada@example.com']);

        $this->post(route('frontend.careers.apply', $job), $this->applicationForm())
            ->assertSessionHasErrorsIn('application', ['email' => 'You have already applied for this position with this email address.']);

        $this->assertSame(1, JobApplication::count());
    }

    public function test_missing_fields_non_document_files_and_filled_honeypots_are_rejected(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);
        $job = JobListing::factory()->create();

        $this->post(route('frontend.careers.apply', $job), $this->applicationForm([
            'first_name' => '',
            'resume' => UploadedFile::fake()->create('virus.exe', 10),
            'website' => 'http://spam.test',
        ]))->assertSessionHasErrorsIn('application', [
            'first_name',
            'resume' => 'Your CV must be a PDF or Word document.',
            'website',
        ]);

        $this->assertSame(0, JobApplication::count());
    }
}
