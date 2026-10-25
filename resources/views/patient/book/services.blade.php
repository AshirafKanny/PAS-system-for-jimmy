<x-layouts.app title="Book an appointment">
    <x-page-header title="Book an appointment" />
    @include('patient.book.steps', ['current' => 1])

    <div class="row g-3">
        @forelse ($services as $service)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">{{ $service->name }}</h2>
                        <p class="text-muted small flex-grow-1">{{ $service->description }}</p>
                        <p class="small mb-3"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service->duration_minutes }} minutes</p>
                        <a href="{{ route('patient.book.slots', $service) }}" class="btn btn-outline-primary stretched-link">
                            Choose a time<span class="visually-hidden"> for {{ $service->name }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <x-empty-state icon="calendar-x" title="No services are open for booking right now">
                        Please try again later or contact the facility.
                    </x-empty-state>
                </div>
            </div>
        @endforelse
    </div>
</x-layouts.app>
