@extends('layouts.main')
@section('title', $job->title)
@include('frontend.careers._styles')
@section('content')
@include('partials.breadcrumb')

@php
    $applicationErrors = $errors->getBag('application');
    $paragraphs = array_filter(preg_split('/\R{2,}/', trim($job->description)));
    $requirements = array_filter(array_map(fn ($line) => trim($line, " \t-•*"), preg_split('/\R/', (string) $job->requirements)));
@endphp

<section class="pt_100 xs_pt_70 pb_100 xs_pb_70">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <article class="careers__panel">
                    <a href="{{ route('frontend.careers.index') }}">&larr; All jobs</a>
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mt-3">
                        <h2 class="mb-0">{{ $job->title }}</h2>
                        @include('frontend.careers._badge')
                    </div>

                    <dl class="careers__facts">
                        @foreach (array_filter(['Department' => $job->department, 'Location' => $job->location, 'Type' => $job->employmentTypeLabel(), 'Salary' => $job->salary, 'Closing date' => $job->closes_on?->format('j F Y')]) as $term => $value)
                            <div>
                                <dt>{{ $term }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <h4>About the role</h4>
                    @foreach ($paragraphs as $paragraph)
                        <p style="white-space: pre-line">{{ $paragraph }}</p>
                    @endforeach

                    @if ($requirements)
                        <h4 class="mt-4">What we're looking for</h4>
                        <ul class="careers__requirements">
                            @foreach ($requirements as $requirement)
                                <li>{{ $requirement }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            </div>

            <div class="col-lg-5">
                <aside id="apply" class="careers__sticky">
                    @if ($job->isAcceptingApplications())
                        <div class="careers__panel">
                            <h3>Apply for this job</h3>

                            @if ($applicationErrors->any())
                                <div class="alert alert-danger mt-3" role="alert">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($applicationErrors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('frontend.careers.apply', $job) }}" enctype="multipart/form-data" class="careers__form row g-3 mt-1">
                                @csrf
                                <div class="d-none" aria-hidden="true">
                                    <label for="website">Leave this empty</label>
                                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                                </div>
                                <div class="col-sm-6">
                                    <label for="first_name">First name</label>
                                    <input id="first_name" type="text" name="first_name" value="{{ old('first_name', Str::before(auth()->user()?->name ?? '', ' ')) }}" required autocomplete="given-name">
                                </div>
                                <div class="col-sm-6">
                                    <label for="last_name">Last name</label>
                                    <input id="last_name" type="text" name="last_name" value="{{ old('last_name', Str::after(auth()->user()?->name ?? '', ' ')) }}" required autocomplete="family-name">
                                </div>
                                <div class="col-12">
                                    <label for="email">Email</label>
                                    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email">
                                </div>
                                <div class="col-12">
                                    <label for="phone">Phone</label>
                                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel">
                                </div>
                                <div class="col-12">
                                    <label for="resume">CV (PDF or Word, up to 5 MB)</label>
                                    <input id="resume" type="file" name="resume" required accept=".pdf,.doc,.docx">
                                </div>
                                <div class="col-12">
                                    <label for="cover_letter">Cover letter (optional)</label>
                                    <textarea id="cover_letter" name="cover_letter" rows="5" maxlength="5000" placeholder="Tell us why you'd be great for this role">{{ old('cover_letter') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <div class="g-recaptcha" data-sitekey="{{ config('captcha.sitekey') }}"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit">Submit application</button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="careers__closed">
                            <h3>{{ $job->isFilled() ? 'This position has been filled' : 'Applications are closed' }}</h3>
                            <p>{{ $job->isFilled() ? 'Thank you for your interest. This job is no longer available.' : 'The closing date for this job has passed.' }} See our other openings.</p>
                            <a href="{{ route('frontend.careers.index') }}">View open jobs</a>
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </div>
</section>
@endsection
