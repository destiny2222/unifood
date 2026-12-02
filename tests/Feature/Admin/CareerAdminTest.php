<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerAdminTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'phone' => '0123', 'password' => Hash::make('password')]);

        $this->actingAs($admin, 'admin');
    }

    /**
     * @return array<string, mixed>
     */
    private function jobForm(array $overrides = []): array
    {
        return [
            'title' => 'Line Cook',
            'department' => 'Kitchen',
            'location' => 'London',
            'employment_type' => 'full_time',
            'salary' => '£13.50 per hour',
            'summary' => 'Cook our menu to order.',
            'description' => 'You will cook during lunch and dinner service.',
            'requirements' => "Food hygiene certificate\nWeekend work",
            'closes_on' => '2026-12-31',
            'status' => JobListing::STATUS_OPEN,
            ...$overrides,
        ];
    }

    public function test_guests_cannot_use_the_careers_admin(): void
    {
        $application = JobApplication::factory()->create();

        $this->get(route('admin.careers.jobs.index'))->assertRedirect();
        $this->post(route('admin.careers.jobs.store'), $this->jobForm())->assertRedirect();
        $this->get(route('admin.careers.applications.resume', $application))->assertRedirect();

        $this->assertSame(1, JobListing::count());
    }

    public function test_admin_pages_render(): void
    {
        $this->loginAdmin();
        $application = JobApplication::factory()->create();

        $this->get(route('admin.careers.jobs.index'))->assertOk()->assertSee($application->jobListing->title)->assertSee('1 new');
        $this->get(route('admin.careers.jobs.create'))->assertOk();
        $this->get(route('admin.careers.jobs.edit', $application->jobListing))->assertOk();
        $this->get(route('admin.careers.applications.index'))->assertOk()->assertSee($application->fullName());
    }

    public function test_admin_creates_a_job_with_a_slug(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.careers.jobs.store'), $this->jobForm())
            ->assertRedirect(route('admin.careers.jobs.index'));

        $job = JobListing::sole();
        $this->assertSame('line-cook', $job->slug);
        $this->assertSame(JobListing::STATUS_OPEN, $job->status);
    }

    public function test_admin_marks_a_job_filled_without_changing_its_link(): void
    {
        $this->loginAdmin();
        $job = JobListing::factory()->create(['title' => 'Line Cook']);

        $this->put(route('admin.careers.jobs.update', $job), $this->jobForm(['title' => 'Senior Line Cook', 'status' => JobListing::STATUS_FILLED]))
            ->assertRedirect(route('admin.careers.jobs.index'));

        $job->refresh();
        $this->assertSame('Senior Line Cook', $job->title);
        $this->assertSame('line-cook', $job->slug);
        $this->assertSame(JobListing::STATUS_FILLED, $job->status);
    }

    public function test_job_form_rejects_missing_fields_and_unknown_values(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.careers.jobs.store'), $this->jobForm(['title' => '', 'location' => '', 'status' => 'taken', 'employment_type' => 'gig']))
            ->assertSessionHasErrors(['title', 'location', 'status', 'employment_type']);

        $this->assertSame(0, JobListing::count());
    }

    public function test_deleting_a_job_removes_its_applications_and_cv_files(): void
    {
        Storage::fake('local');
        $this->loginAdmin();
        $application = JobApplication::factory()->create();
        Storage::disk('local')->put($application->resume_path, 'cv');

        $this->delete(route('admin.careers.jobs.destroy', $application->jobListing))->assertRedirect(route('admin.careers.jobs.index'));

        $this->assertSame(0, JobListing::count());
        $this->assertSame(0, JobApplication::count());
        Storage::disk('local')->assertMissing($application->resume_path);
    }

    public function test_applications_can_be_filtered_by_job(): void
    {
        $this->loginAdmin();
        $cook = JobListing::factory()->create();
        JobApplication::factory()->for($cook)->create(['first_name' => 'Ada']);
        JobApplication::factory()->create(['first_name' => 'Bola']);

        $this->get(route('admin.careers.applications.index', ['job' => $cook->id]))
            ->assertOk()
            ->assertSee('Ada')
            ->assertDontSee('Bola');
    }

    public function test_opening_a_new_application_moves_it_to_reviewing(): void
    {
        $this->loginAdmin();
        $application = JobApplication::factory()->create(['cover_letter' => 'I love cooking.']);

        $this->get(route('admin.careers.applications.show', $application))->assertOk()->assertSee('I love cooking.');

        $this->assertSame(JobApplication::STATUS_REVIEWING, $application->fresh()->status);
    }

    public function test_hiring_with_the_box_ticked_marks_the_job_filled(): void
    {
        $this->loginAdmin();
        $application = JobApplication::factory()->create();

        $this->put(route('admin.careers.applications.update', $application), ['status' => 'hired', 'mark_job_filled' => '1'])->assertRedirect();

        $this->assertSame(JobApplication::STATUS_HIRED, $application->fresh()->status);
        $this->assertSame(JobListing::STATUS_FILLED, $application->jobListing->fresh()->status);
    }

    public function test_other_statuses_leave_the_job_open(): void
    {
        $this->loginAdmin();
        $application = JobApplication::factory()->create();

        $this->put(route('admin.careers.applications.update', $application), ['status' => 'shortlisted', 'mark_job_filled' => '1']);

        $this->assertSame(JobListing::STATUS_OPEN, $application->jobListing->fresh()->status);
    }

    public function test_cv_downloads_with_its_original_name(): void
    {
        Storage::fake('local');
        $this->loginAdmin();
        $application = JobApplication::factory()->create(['resume_name' => 'ada-cv.pdf']);
        Storage::disk('local')->put($application->resume_path, 'cv contents');

        $this->get(route('admin.careers.applications.resume', $application))
            ->assertOk()
            ->assertDownload('ada-cv.pdf');
    }

    public function test_deleting_an_application_removes_its_cv_file(): void
    {
        Storage::fake('local');
        $this->loginAdmin();
        $application = JobApplication::factory()->create();
        Storage::disk('local')->put($application->resume_path, 'cv');

        $this->delete(route('admin.careers.applications.destroy', $application))
            ->assertRedirect(route('admin.careers.applications.index'));

        $this->assertSame(0, JobApplication::count());
        Storage::disk('local')->assertMissing($application->resume_path);
    }
}
