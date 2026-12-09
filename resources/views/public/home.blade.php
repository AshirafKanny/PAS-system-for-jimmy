@php($rules = app(\App\Support\BookingRules::class)->all())
<x-layouts.public>
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="hero-eyebrow"><i class="bi bi-calendar2-check" aria-hidden="true"></i>Online appointment booking</span>
                    <h1>Book your clinic appointment without the queue.</h1>
                    <p class="hero-lead">
                        See which times are free, request the one that suits you, and follow it from request to confirmation.
                        No phone calls, no waiting at reception.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Open my dashboard</a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Book an appointment</a>
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg">I already have an account</a>
                        @endauth
                    </div>
                    @if ($phone = $facility->get('facility_phone'))
                        <p class="small text-muted mt-4 mb-0">
                            Prefer to talk to someone? Call <a href="{{ $facility->telLink($phone) }}">{{ $phone }}</a>@if ($hours = $facility->get('facility_reception_hours')), {{ $hours }}@endif.
                        </p>
                    @endif
                </div>
                <div class="col-lg-6">
                    <div class="card availability-card">
                        <div class="card-header">
                            <span><i class="bi bi-clock-history text-primary me-2" aria-hidden="true"></i>Next available times</span>
                            <a href="{{ route('services') }}" class="small">All services</a>
                        </div>
                        @forelse ($services->take(6) as $service)
                            @php($slot = $nextSlots[$service->id] ?? null)
                            <div class="availability-row">
                                <div class="min-w-0">
                                    <div class="fw-semibold">{{ $service->name }}</div>
                                    <div class="small text-muted">{{ $service->duration_minutes }} minutes</div>
                                </div>
                                @if ($slot)
                                    <span class="availability-time font-tabular">
                                        @if ($slot->start->isToday())
                                            Today, {{ $slot->start->format('H:i') }}
                                        @elseif ($slot->start->isTomorrow())
                                            Tomorrow, {{ $slot->start->format('H:i') }}
                                        @else
                                            {{ $slot->start->format('D j M, H:i') }}
                                        @endif
                                    </span>
                                @else
                                    <span class="availability-time is-none">Fully booked for 3 weeks</span>
                                @endif
                            </div>
                        @empty
                            <x-empty-state icon="calendar-x" title="No services are open for booking at the moment." />
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="how-heading">
        <div class="container">
            <div class="section-head">
                <h2 id="how-heading">Booking takes about two minutes</h2>
                <p>Create an account once, then book any service in three steps.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">1</span>
                        <h3>Choose a service</h3>
                        <p>Each service shows its appointment length and opening hours.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">2</span>
                        <h3>Pick a free time</h3>
                        <p>Only times that are actually free are offered, from {{ $rules['min_notice_hours'] }} {{ Str::plural('hour', $rules['min_notice_hours']) }} to {{ $rules['max_advance_days'] }} days ahead.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">3</span>
                        <h3>Get your reference</h3>
                        <p>
                            @if ($rules['approval_mode'] === 'manual')
                                You receive a reference immediately, and a notification when staff confirm the appointment.
                            @else
                                Your appointment is confirmed straight away and you receive a reference number.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($services->isNotEmpty())
        <section class="section section-white" aria-labelledby="services-heading">
            <div class="container">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 section-head mw-100">
                    <div>
                        <h2 id="services-heading">Services you can book online</h2>
                        <p>Choose the service you need when you book. Opening hours differ by service.</p>
                    </div>
                    <a href="{{ route('services') }}" class="btn btn-outline-secondary flex-none">Opening hours</a>
                </div>
                <div class="row g-3">
                    @foreach ($services as $service)
                        <div class="col-md-6 col-lg-4">
                            <div class="card service-card">
                                <div class="card-body d-flex flex-column">
                                    <span class="service-icon" aria-hidden="true"><i class="bi bi-clipboard2-pulse"></i></span>
                                    <h3>{{ $service->name }}</h3>
                                    <p class="text-muted small mb-3">{{ $service->description }}</p>
                                    <div class="service-meta">
                                        <span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service->duration_minutes }} min</span>
                                        @if ($nextSlots[$service->id] ?? null)
                                            <span><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>Next: {{ $nextSlots[$service->id]->start->format('D j M') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <h3 class="h6"><i class="bi bi-shield-lock text-primary me-2" aria-hidden="true"></i>Your details stay private</h3>
                    <p class="text-muted small mb-0">Only appointment information is stored. Emails contain the reference and time, never medical details.</p>
                </div>
                <div class="col-md-4">
                    <h3 class="h6"><i class="bi bi-arrow-repeat text-primary me-2" aria-hidden="true"></i>Change of plans</h3>
                    <p class="text-muted small mb-0">Reschedule up to {{ $rules['reschedule_cutoff_hours'] }} hours before, or cancel up to {{ $rules['cancellation_cutoff_hours'] }} hours before, so the time goes to someone else.</p>
                </div>
                <div class="col-md-4">
                    <h3 class="h6"><i class="bi bi-bell text-primary me-2" aria-hidden="true"></i>Reminders</h3>
                    <p class="text-muted small mb-0">We remind you {{ $rules['reminder_hours_before'] }} hours before every confirmed appointment.</p>
                </div>
            </div>

            <div class="cta-band d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <h2 class="h3 mb-2">Ready to book?</h2>
                    <p>Create your account and choose a time in a few minutes.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-light btn-lg">Open my dashboard</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-light btn-lg">Create an account</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg">Sign in</a>
                    @endauth
                </div>
            </div>

            <div class="notice-emergency mt-4" role="note">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>
                    <strong>Not for emergencies.</strong> If you need urgent medical care, go to the nearest health facility
                    @if ($emergency = $facility->get('facility_emergency_phone'))
                        or call <a href="{{ $facility->telLink($emergency) }}">{{ $emergency }}</a>
                    @endif
                    &mdash; do not wait for an online appointment.
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
