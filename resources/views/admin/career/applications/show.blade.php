@extends('layouts.master')
@section('heading', 'Job Application')
@section('content')

<div class="container-xxl">
     <div class="row">
          <div class="col-xl-8">
               <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                         <div>
                              <h4 class="card-title mb-1">{{ $application->fullName() }} — {{ $application->jobListing->title }}</h4>
                              <p class="text-muted mb-0">Received {{ $application->created_at->format('l j F Y, H:i') }}</p>
                         </div>
                         <a href="{{ route('admin.careers.applications.index', ['job' => $application->job_listing_id]) }}" class="btn btn-sm btn-light">All applications for this job</a>
                    </div>
                    <div class="card-body">
                         <dl class="row mb-4">
                              <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></dd>
                              <dt class="col-sm-3">Phone</dt><dd class="col-sm-9"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $application->phone) }}">{{ $application->phone }}</a></dd>
                              <dt class="col-sm-3">CV</dt><dd class="col-sm-9"><a href="{{ route('admin.careers.applications.resume', $application) }}">{{ $application->resume_name }}</a></dd>
                              <dt class="col-sm-3">Job status</dt><dd class="col-sm-9"><span class="badge {{ $application->jobListing->statusBadgeClass() }}">{{ $application->jobListing->statusLabel() }}</span></dd>
                         </dl>
                         <h5 class="mb-2">Cover letter</h5>
                         <div class="p-3 rounded bg-light-subtle" style="white-space: pre-line">{{ $application->cover_letter ?: 'No cover letter.' }}</div>
                    </div>
                    <div class="card-footer border-top d-flex gap-2 flex-wrap">
                         <a href="mailto:{{ $application->email }}?subject={{ rawurlencode('Your application: '.$application->jobListing->title) }}" class="btn btn-primary">Reply by email</a>
                         <form action="{{ route('admin.careers.applications.destroy', $application) }}" method="POST" onsubmit="return confirm('Delete this application and its CV?')">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-soft-danger">Delete</button>
                         </form>
                    </div>
               </div>
          </div>
          <div class="col-xl-4">
               <div class="card">
                    <div class="card-header"><h4 class="card-title mb-0">Application status</h4></div>
                    <div class="card-body">
                         <form action="{{ route('admin.careers.applications.update', $application) }}" method="POST">
                              @csrf
                              @method('PUT')
                              <label for="application-status" class="form-label">Status</label>
                              <select id="application-status" name="status" class="form-select mb-3">
                                   @foreach (\App\Models\JobApplication::STATUSES as $value => $label)
                                        <option value="{{ $value }}" @selected($application->status === $value)>{{ $label }}</option>
                                   @endforeach
                              </select>
                              @unless ($application->jobListing->isFilled())
                                   <div class="form-check mb-3">
                                        <input type="checkbox" class="form-check-input" id="mark-job-filled" name="mark_job_filled" value="1">
                                        <label class="form-check-label" for="mark-job-filled">If hired, mark the job as filled on the careers page</label>
                                   </div>
                              @endunless
                              <button type="submit" class="btn btn-success w-100">Save status</button>
                         </form>
                    </div>
               </div>
          </div>
     </div>
</div>
@endsection
