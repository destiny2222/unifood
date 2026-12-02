@extends('layouts.master')
@section('heading', 'Job Applications')
@section('content')

<div class="container-xxl">
     <div class="row">
          <div class="col-xl-12">
               <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                         <h4 class="card-title mb-0">{{ $selectedJob ? 'Applications for '.$selectedJob->title : 'All applications' }}</h4>
                         <form method="GET" action="{{ route('admin.careers.applications.index') }}" class="d-flex gap-2">
                              <label for="job-filter" class="visually-hidden">Filter by job</label>
                              <select id="job-filter" name="job" class="form-select form-select-sm" style="width: 14rem" onchange="this.form.submit()">
                                   <option value="">All jobs</option>
                                   @foreach ($jobs as $job)
                                        <option value="{{ $job->id }}" @selected($selectedJob?->id === $job->id)>{{ $job->title }}</option>
                                   @endforeach
                              </select>
                              <noscript><button type="submit" class="btn btn-sm btn-soft-primary">Filter</button></noscript>
                         </form>
                    </div>
                    <div class="table-responsive">
                         <table class="table align-middle mb-0 table-hover table-centered">
                              <thead class="bg-light-subtle">
                                   <tr>
                                        <th>Received</th>
                                        <th>Applicant</th>
                                        <th>Job</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                   </tr>
                              </thead>
                              <tbody>
                                   @forelse ($applications as $application)
                                        <tr @class(['fw-semibold' => $application->status === \App\Models\JobApplication::STATUS_NEW])>
                                             <td class="text-nowrap">{{ $application->created_at->format('j M Y, H:i') }}</td>
                                             <td>{{ $application->fullName() }}<br><span class="text-muted fw-normal">{{ $application->email }}</span></td>
                                             <td>{{ $application->jobListing->title }}</td>
                                             <td><span class="badge {{ $application->statusBadgeClass() }} px-2 py-1 fs-12">{{ $application->statusLabel() }}</span></td>
                                             <td>
                                                  <div class="d-flex gap-2">
                                                       <a href="{{ route('admin.careers.applications.show', $application) }}" class="btn btn-light btn-sm" aria-label="Open application from {{ $application->fullName() }}">
                                                            <iconify-icon icon="solar:eye-broken" class="align-middle fs-18"></iconify-icon>
                                                       </a>
                                                       <a href="{{ route('admin.careers.applications.resume', $application) }}" class="btn btn-soft-primary btn-sm" aria-label="Download CV from {{ $application->fullName() }}">
                                                            <iconify-icon icon="solar:download-minimalistic-broken" class="align-middle fs-18"></iconify-icon>
                                                       </a>
                                                       <form action="{{ route('admin.careers.applications.destroy', $application) }}" method="POST" onsubmit="return confirm('Delete this application and its CV?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-soft-danger btn-sm" aria-label="Delete application from {{ $application->fullName() }}">
                                                                 <iconify-icon icon="solar:trash-bin-minimalistic-2-broken" class="align-middle fs-18"></iconify-icon>
                                                            </button>
                                                       </form>
                                                  </div>
                                             </td>
                                        </tr>
                                   @empty
                                        <tr><td colspan="5" class="text-center text-muted py-5">No applications yet.</td></tr>
                                   @endforelse
                              </tbody>
                         </table>
                    </div>
                    @if ($applications->hasPages())
                         <div class="card-footer border-top">{{ $applications->links() }}</div>
                    @endif
               </div>
          </div>
     </div>
</div>
@endsection
