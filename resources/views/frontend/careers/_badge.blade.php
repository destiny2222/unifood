<span @class([
    'careers__badge',
    'is-open' => $job->isAcceptingApplications(),
    'is-filled' => $job->isFilled(),
    'is-closed' => ! $job->isAcceptingApplications() && ! $job->isFilled(),
])>{{ $job->availabilityLabel() }}</span>
