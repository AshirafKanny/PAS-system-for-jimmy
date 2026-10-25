<x-layouts.app title="Reschedule appointment">
    <x-page-header title="Choose a new time"
        :subtitle="$appointment->service->name.' · currently '.$appointment->starts_at->format('l j F, H:i')"
        :back="route('patient.appointments.show', $appointment)" back-label="Back to appointment" />

    <form method="POST" action="{{ route('patient.appointments.reschedule.update', $appointment) }}">
        @csrf
        @method('PUT')

        <x-slot-picker :picker="$picker" :base-url="route('patient.appointments.reschedule', $appointment)" :current="$appointment->starts_at" />

        @if ($picker->selected)
            <div class="mt-4">
                @if ($requiresApproval)
                    <p class="small text-muted">The new time will need to be confirmed by staff again. Your current time is released as soon as you move.</p>
                @endif
                <button type="submit" class="btn btn-primary">Move my appointment</button>
            </div>
        @endif
    </form>
</x-layouts.app>
