<x-layouts.public title="Contact">
    <x-page-intro title="Contact and help" subtitle="Questions about an appointment, your account or online booking." />

    <div class="container pb-5">
        <div class="row g-4">
            @if ($facility->hasContactDetails())
                <div class="col-lg-5">
                    <div class="card h-100">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3">{{ $facility->name() }}</h2>
                            <ul class="contact-list">
                                @if ($phone = $facility->get('facility_phone'))
                                    <li>
                                        <i class="bi bi-telephone" aria-hidden="true"></i>
                                        <div><div class="contact-label">Telephone</div><a href="{{ $facility->telLink($phone) }}" class="fw-semibold">{{ $phone }}</a></div>
                                    </li>
                                @endif
                                @if ($email = $facility->get('facility_email'))
                                    <li>
                                        <i class="bi bi-envelope" aria-hidden="true"></i>
                                        <div><div class="contact-label">Email</div><a href="mailto:{{ $email }}" class="fw-semibold">{{ $email }}</a></div>
                                    </li>
                                @endif
                                @if ($address = $facility->get('facility_address'))
                                    <li>
                                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                        <div><div class="contact-label">Address</div><span class="fw-semibold">{{ $address }}</span></div>
                                    </li>
                                @endif
                                @if ($hours = $facility->get('facility_reception_hours'))
                                    <li>
                                        <i class="bi bi-clock" aria-hidden="true"></i>
                                        <div><div class="contact-label">Reception hours</div><span class="fw-semibold">{{ $hours }}</span></div>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <div @class(['col-lg-7' => $facility->hasContactDetails(), 'col-lg-8' => ! $facility->hasContactDetails()])>
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5">Help with an appointment</h2>
                        <p class="text-muted">
                            Your appointments page shows the status of every booking and any message from our staff.
                            Changes are also sent to you as notifications and by email.
                        </p>
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open my dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary">Sign in to see my appointments</a>
                        @endauth

                        <h3 class="h6 mt-4">Common questions</h3>
                        <dl class="small mb-0">
                            <dt>I can't cancel or reschedule online.</dt>
                            <dd class="text-muted">Changes close a set number of hours before the appointment. After that, please contact reception directly.</dd>
                            <dt>I didn't receive the verification email.</dt>
                            <dd class="text-muted">Check your spam folder, then sign in and use "Send the link again" on the verification page.</dd>
                            <dt>I forgot my password.</dt>
                            <dd class="text-muted mb-0">Use <a href="{{ route('password.request') }}">Forgot password</a> on the sign-in page to choose a new one.</dd>
                        </dl>
                    </div>
                </div>

                <div class="notice-emergency" role="note">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <div>
                        <strong>Emergencies:</strong> do not use online booking for urgent medical problems. Go to the nearest health facility
                        @if ($emergency = $facility->get('facility_emergency_phone'))
                            or call <a href="{{ $facility->telLink($emergency) }}">{{ $emergency }}</a>
                        @endif.
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
