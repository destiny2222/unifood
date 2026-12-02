<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobListing\StoreRequest;
use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JobListingController extends Controller
{
    public function index(): View
    {
        return view('admin.career.jobs.index', [
            'jobs' => JobListing::query()
                ->withCount([
                    'applications',
                    'applications as new_applications_count' => fn ($query) => $query->where('status', JobApplication::STATUS_NEW),
                ])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.career.jobs.create');
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $job = JobListing::create($request->validated());

        return redirect()->route('admin.careers.jobs.index')->with('success', 'Job "'.$job->title.'" added.');
    }

    public function edit(JobListing $jobListing): View
    {
        return view('admin.career.jobs.edit', ['job' => $jobListing]);
    }

    public function update(StoreRequest $request, JobListing $jobListing): RedirectResponse
    {
        $jobListing->update($request->validated());

        return redirect()->route('admin.careers.jobs.index')->with('success', 'Job "'.$jobListing->title.'" updated.');
    }

    /**
     * Applications are removed by the database cascade, so their CV files are deleted here first.
     */
    public function destroy(JobListing $jobListing): RedirectResponse
    {
        Storage::disk(JobApplication::RESUME_DISK)->delete($jobListing->applications()->pluck('resume_path')->all());
        $jobListing->delete();

        return redirect()->route('admin.careers.jobs.index')->with('success', 'Job deleted.');
    }
}
