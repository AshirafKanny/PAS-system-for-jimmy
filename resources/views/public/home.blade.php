<x-layouts.public>
    <div class="container">
        <div class="row align-items-center g-4 py-lg-4">
            <div class="col-lg-7">
                <h1 class="display-6 fw-semibold mb-3">Request and manage clinic appointments online</h1>
                <p class="lead text-muted mb-4">
                    See which times are free, send an appointment request, and follow its status without phoning or queuing at reception.
                    Staff review requests and confirm them through the same system.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Go to my dashboard</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Create an account</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary btn-lg">Sign in</a>
                    @endauth
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted mb-3">What you can do</h2>
                        <ul class="list-unstyled mb-0 d-grid gap-2">
                            <li><i class="bi bi-calendar-week text-primary me-2" aria-hidden="true"></i>Choose a service, date and time</li>
                            <li><i class="bi bi-hash text-primary me-2" aria-hidden="true"></i>Receive a reference number for every request</li>
                            <li><i class="bi bi-bell text-primary me-2" aria-hidden="true"></i>Get notified when staff confirm or change it</li>
                            <li><i class="bi bi-arrow-repeat text-primary me-2" aria-hidden="true"></i>Reschedule or cancel within the allowed time</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <hr class="my-5">

        <section aria-labelledby="services-heading">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <h2 class="h4 mb-0" id="services-heading">Services you can book</h2>
                <a href="{{ route('services') }}">Opening hours and details</a>
            </div>
            @if ($services->isEmpty())
                <div class="card"><x-empty-state icon="calendar-x" title="No services are open for booking at the moment." /></div>
            @else
                <div class="row g-3">
                    @foreach ($services as $service)
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h3 class="h6">{{ $service->name }}</h3>
                                    <p class="text-muted small mb-2">{{ $service->description }}</p>
                                    <span class="small"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service->duration_minutes }} minutes</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="alert alert-light border mt-5 mb-0" role="note">
            <strong>This system only handles appointment times.</strong>
            It does not store medical records, test results or diagnoses. If you need urgent medical care, go to the nearest health facility &mdash; do not wait for an online appointment.
        </div>
    </div>
</x-layouts.public>
