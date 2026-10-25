<x-layouts.app title="Move appointment">
    <x-page-header :title="'Move '.$appointment->reference"
        :subtitle="$appointment->patient->name.' · '.$appointment->service->name.' · currently '.$appointment->starts_at->format('D j M, H:i')"
        :back="route('staff.appointments.show', $appointment)" back-label="Back to appointment" />

    <form method="POST" action="{{ route('staff.appointments.reschedule.update', $appointment) }}">
        @csrf
        @method('PUT')

        <x-slot-picker :picker="$picker" :base-url="route('staff.appointments.reschedule', $appointment)" :current="$appointment->starts_at" />

        @if ($picker->selected)
            <div class="row mt-4">
                <div class="col-lg-6">
                    <x-textarea name="reason" label="Reason shown to the patient" maxlength="255" rows="2" required help="For example: clinic session moved. Do not include medical details." />
                    <button type="submit" class="btn btn-primary">Move appointment and notify patient</button>
                </div>
            </div>
        @endif
    </form>
</x-layouts.app>
