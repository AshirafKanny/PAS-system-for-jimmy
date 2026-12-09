<x-layouts.app :title="'Appointment '.$appointment->reference">
    <x-page-header :title="'Appointment '.$appointment->reference" :back="route('patient.appointments.index')" back-label="My appointments" />

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Details</span>
                    <x-status-badge :status="$appointment->status" />
                </div>
                <div class="card-body">
                    <dl class="details">
                        <dt>Service</dt>
                        <dd>{{ $appointment->service->name }}</dd>
                        <dt>Date</dt>
                        <dd>{{ $appointment->starts_at->format('l j F Y') }}</dd>
                        <dt>Time</dt>
                        <dd class="font-tabular">{{ $appointment->starts_at->format('H:i') }} &ndash; {{ $appointment->ends_at->format('H:i') }}</dd>
                        <dt>Reference</dt>
                        <dd class="font-tabular">{{ $appointment->reference }}</dd>
                        @if ($appointment->patient_note)
                            <dt>Your note</dt>
                            <dd>{{ $appointment->patient_note }}</dd>
                        @endif
                        @if ($appointment->status_reason && ! $appointment->isActive())
                            <dt>Message from staff</dt>
                            <dd>{{ $appointment->status_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($appointment->isActive())
                <div class="card">
                    <div class="card-header">Change this appointment</div>
                    <div class="card-body">
                        @if ($canReschedule->allowed())
                            <a href="{{ route('patient.appointments.reschedule', $appointment) }}" class="btn btn-outline-primary mb-3">Choose a different time</a>
                        @else
                            <p class="small text-muted">{{ $canReschedule->message() }}</p>
                        @endif

                        @if ($canCancel->allowed())
                            <form method="POST" action="{{ route('patient.appointments.cancel', $appointment) }}" data-confirm="Cancel your appointment on {{ $appointment->starts_at->format('l j F \a\t H:i') }}? This cannot be undone." data-confirm-button="Cancel appointment">
                                @csrf
                                <x-input name="reason" label="Reason for cancelling (optional)" maxlength="255" />
                                <button type="submit" class="btn btn-outline-danger">Cancel appointment</button>
                            </form>
                        @elseif ($canCancel->message() !== $canReschedule->message())
                            <p class="small text-muted mb-0">{{ $canCancel->message() }}</p>
                        @endif

                        @if ((! $canCancel->allowed() || ! $canReschedule->allowed()) && ($phone = $facility->get('facility_phone')))
                            <a href="{{ $facility->telLink($phone) }}" class="btn btn-outline-secondary mt-3">
                                <i class="bi bi-telephone me-1" aria-hidden="true"></i>Call reception: {{ $phone }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">History</div>
                <div class="card-body">
                    <x-status-history :changes="$appointment->statusChanges->sortBy('id')" :show-actor="false" />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
