<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\Admin;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Notifications\JobApplicationConfirmation;
use App\Notifications\JobApplicationReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

class CareerController extends Controller
{
    /**
     * Open jobs first, then filled ones so visitors can see the role is taken.
     */
    public function index(): View
    {
        $jobs = JobListing::query()
            ->publiclyVisible()
            ->orderByRaw('case when status = ? then 0 else 1 end', [JobListing::STATUS_OPEN])
            ->latest()
            ->get();

        return view('frontend.careers.index', ['jobs' => $jobs]);
    }

    public function show(JobListing $jobListing): View
    {
        abort_unless($jobListing->isPubliclyVisible(), 404);

        return view('frontend.careers.show', ['job' => $jobListing]);
    }

    /**
     * Save the application and CV, then email the careers inbox (or every admin when none is set) and send the applicant a confirmation. A mail problem never loses the application.
     */
    public function apply(StoreJobApplicationRequest $request, JobListing $jobListing): RedirectResponse
    {
        $resume = $request->file('resume');

        $application = $jobListing->applications()->create([
            ...$request->safe()->only(['first_name', 'last_name', 'email', 'phone', 'cover_letter']),
            'user_id' => $request->user()?->id,
            'resume_path' => $resume->store('job-applications', JobApplication::RESUME_DISK),
            'resume_name' => $resume->getClientOriginalName(),
            'status' => JobApplication::STATUS_NEW,
        ]);

        try {
            $notification = new JobApplicationReceived($application);

            if ($careersAddress = config('mail.careers_address')) {
                Notification::route('mail', $careersAddress)->notify($notification);
            } else {
                Notification::send(Admin::all(), $notification);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            Notification::route('mail', [$application->email => $application->fullName()])
                ->notify(new JobApplicationConfirmation($application));
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('frontend.careers.show', $jobListing)
            ->with('success', 'Thanks, '.$application->first_name.'! Your application has been sent.');
    }
}
