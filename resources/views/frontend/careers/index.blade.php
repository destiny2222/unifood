@extends('layouts.main')
@section('title', 'Careers')
@include('frontend.careers._styles')
@section('content')
@include('partials.breadcrumb')

<section class="pt_100 xs_pt_70 pb_100 xs_pb_70">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-9">
                <div class="text-center mb-5 wow fadeInUp" data-wow-duration="1s">
                    <h2>Join our team</h2>
                    <p class="mt-3">We're always looking for people who care about good food. Jobs marked "Position filled" have been taken.</p>
                </div>

                @forelse ($jobs as $job)
                    <div @class(['careers__job mb-4 wow fadeInUp', 'is-unavailable' => ! $job->isAcceptingApplications()]) data-wow-duration="1s">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                <h3><a href="{{ route('frontend.careers.show', $job) }}">{{ $job->title }}</a></h3>
                                <ul class="careers__chips">
                                    @foreach (array_filter([$job->department, $job->location, $job->employmentTypeLabel(), $job->salary]) as $detail)
                                        <li>{{ $detail }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @include('frontend.careers._badge')
                        </div>
                        <p class="mt-3 mb-0">{{ $job->summary }}</p>
                        @if ($job->isAcceptingApplications() && $job->closes_on)
                            <p class="mt-2 mb-0 fw-semibold">Apply by {{ $job->closes_on->format('j F Y') }}</p>
                        @endif
                    </div>
                @empty
                    <div class="careers__panel text-center">
                        <h3>No openings right now</h3>
                        <p class="mt-2 mb-0">Check back soon, or <a href="{{ route('frontend.contact') }}">get in touch</a> to tell us about yourself.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endsection
