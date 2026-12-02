<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobApplication\UpdateStatusRequest;
use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    /**
     * Newest first; ?job=<id> narrows the list to one job.
     */
    public function index(Request $request): View
    {
        $selectedJob = $request->filled('job') ? JobListing::query()->find($request->integer('job')) : null;

        return view('admin.career.applications.index', [
            'applications' => JobApplication::query()
                ->with('jobListing:id,title,slug')
                ->when($selectedJob, fn ($query) => $query->whereBelongsTo($selectedJob))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'jobs' => JobListing::query()->orderBy('title')->get(['id', 'title']),
            'selectedJob' => $selectedJob,
        ]);
    }

    public function show(JobApplication $jobApplication): View
    {
        if ($jobApplication->status === JobApplication::STATUS_NEW) {
            $jobApplication->update(['status' => JobApplication::STATUS_REVIEWING]);
        }

        return view('admin.career.applications.show', ['application' => $jobApplication->load('jobListing')]);
    }

    /**
     * Hiring someone can also mark the job as filled, so the careers page shows it as taken.
     */
    public function update(UpdateStatusRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->update(['status' => $request->validated('status')]);

        if ($jobApplication->status === JobApplication::STATUS_HIRED && $request->boolean('mark_job_filled')) {
            $jobApplication->jobListing->update(['status' => JobListing::STATUS_FILLED]);
        }

        return back()->with('success', $jobApplication->fullName().' marked '.$jobApplication->statusLabel().'.');
    }

    public function resume(JobApplication $jobApplication): StreamedResponse
    {
        $disk = Storage::disk(JobApplication::RESUME_DISK);
        abort_unless($disk->exists($jobApplication->resume_path), 404);

        return $disk->download($jobApplication->resume_path, $jobApplication->resume_name);
    }

    public function destroy(JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->delete();

        return redirect()->route('admin.careers.applications.index')->with('success', 'Application deleted.');
    }
}
