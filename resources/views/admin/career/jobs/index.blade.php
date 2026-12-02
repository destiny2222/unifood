@extends('layouts.master')
@section('heading', 'Job Listings')
@section('content')

<div class="container-xxl">
     <div class="row">
          <div class="col-xl-12">
               <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                         <div>
                              <h4 class="card-title mb-1">Jobs on the Careers page</h4>
                              <p class="text-muted mb-0">Open jobs take applications. Filled jobs stay listed as taken. Closed jobs are hidden.</p>
                         </div>
                         <a href="{{ route('admin.careers.jobs.create') }}" class="btn btn-sm btn-primary">Add Job</a>
                    </div>
                    <div class="table-responsive">
                         <table class="table align-middle mb-0 table-hover table-centered">
                              <thead class="bg-light-subtle">
                                   <tr>
                                        <th>Job</th>
                                        <th>Type</th>
                                        <th>Closes</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                   </tr>
                              </thead>
                              <tbody>
                                   @forelse ($jobs as $job)
                                        <tr>
                                             <td>
                                                  <span class="fw-semibold">{{ $job->title }}</span><br>
                                                  <span class="text-muted">{{ collect([$job->department, $job->location])->filter()->join(' · ') }}</span>
                                             </td>
                                             <td>{{ $job->employmentTypeLabel() }}</td>
                                             <td class="text-nowrap">{{ $job->closes_on?->format('j M Y') ?? '—' }}</td>
                                             <td>
                                                  <a href="{{ route('admin.careers.applications.index', ['job' => $job->id]) }}">{{ $job->applications_count }}</a>
                                                  @if ($job->new_applications_count)
                                                       <span class="badge bg-primary ms-1">{{ $job->new_applications_count }} new</span>
                                                  @endif
                                             </td>
                                             <td><span class="badge {{ $job->statusBadgeClass() }} px-2 py-1 fs-12">{{ $job->statusLabel() }}</span></td>
                                             <td>
                                                  <div class="d-flex gap-2">
                                                       @if ($job->isPubliclyVisible())
                                                            <a href="{{ route('frontend.careers.show', $job) }}" target="_blank" class="btn btn-light btn-sm" aria-label="View {{ $job->title }} on the site">
                                                                 <iconify-icon icon="solar:eye-broken" class="align-middle fs-18"></iconify-icon>
                                                            </a>
                                                       @endif
                                                       <a href="{{ route('admin.careers.jobs.edit', $job) }}" class="btn btn-soft-primary btn-sm" aria-label="Edit {{ $job->title }}">
                                                            <iconify-icon icon="solar:pen-2-broken" class="align-middle fs-18"></iconify-icon>
                                                       </a>
                                                       <form action="{{ route('admin.careers.jobs.destroy', $job) }}" method="POST" onsubmit="return confirm('Delete this job and all its applications?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-soft-danger btn-sm" aria-label="Delete {{ $job->title }}">
                                                                 <iconify-icon icon="solar:trash-bin-minimalistic-2-broken" class="align-middle fs-18"></iconify-icon>
                                                            </button>
                                                       </form>
                                                  </div>
                                             </td>
                                        </tr>
                                   @empty
                                        <tr><td colspan="6" class="text-center text-muted py-5">No jobs yet. <a href="{{ route('admin.careers.jobs.create') }}">Add your first job</a>.</td></tr>
                                   @endforelse
                              </tbody>
                         </table>
                    </div>
                    @if ($jobs->hasPages())
                         <div class="card-footer border-top">{{ $jobs->links() }}</div>
                    @endif
               </div>
          </div>
     </div>
</div>
@endsection
