<x-layouts.app :title="'Appointment '.$appointment->reference">
    <x-page-header :title="'Appointment '.$appointment->reference" :back="route('staff.appointments.index')" back-label="Appointments" />

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Appointment</span>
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
                        <dt>Requested</dt>
                        <dd>{{ $appointment->created_at->format('j M Y, H:i') }}</dd>
                        @if ($appointment->patient_note)
                            <dt>Patient's note</dt>
                            <dd>{{ $appointment->patient_note }}</dd>
                        @endif
                        @if ($appointment->status_reason)
                            <dt>Latest reason</dt>
                            <dd>{{ $appointment->status_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">Patient</div>
                <div class="card-body">
                    <dl class="details">
                        <dt>Name</dt>
                        <dd>{{ $appointment->patient->name }}</dd>
                        <dt>Phone</dt>
                        <dd class="font-tabular">{{ $appointment->patient->phone ?? '—' }}</dd>
                        <dt>Email</dt>
                        <dd>{{ $appointment->patient->email }}</dd>
                        <dt>Date of birth</dt>
                        <dd>{{ $appointment->patient->patientProfile?->date_of_birth?->format('j M Y') ?? '—' }}</dd>
                        @if ($appointment->patient->patientProfile?->clinic_number)
                            <dt>Clinic number</dt>
                            <dd>{{ $appointment->patient->patientProfile->clinic_number }}</dd>
                        @endif
                    </dl>
                    <a href="{{ route('staff.appointments.index', ['q' => $appointment->patient->email]) }}" class="small d-inline-block mt-2">All appointments for this patient</a>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            @can(\App\Support\Abilities::APPOINTMENTS_MANAGE)
                @if ($canReview || $canCancel || $canReschedule || $canRecordAttendance)
                    <div class="card mb-4">
                        <div class="card-header">Actions</div>
                        <div class="card-body d-grid gap-3">
                            @if ($canReview)
                                <form method="POST" action="{{ route('staff.appointments.confirm', $appointment) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">Confirm appointment</button>
                                </form>
                            @endif

                            @if ($canRecordAttendance)
                                <form method="POST" action="{{ route('staff.appointments.attendance', $appointment) }}" class="d-flex gap-2">
                                    @csrf
                                    <button name="outcome" value="completed" class="btn btn-outline-success flex-fill">Mark attended</button>
                                    <button name="outcome" value="no_show" class="btn btn-outline-danger flex-fill">Mark no-show</button>
                                </form>
                            @endif

                            @if ($canReschedule)
                                <a href="{{ route('staff.appointments.reschedule', $appointment) }}" class="btn btn-outline-primary">Move to another time</a>
                            @endif

                            @if ($canReview)
                                <details @if ($errors->has('reason') && old('_action') === 'decline') open @endif>
                                    <summary class="text-danger">Decline request</summary>
                                    <form method="POST" action="{{ route('staff.appointments.decline', $appointment) }}" class="mt-2" data-confirm="Decline this request? The patient will be notified." data-confirm-button="Decline request">
                                        @csrf
                                        <input type="hidden" name="_action" value="decline">
                                        <x-textarea name="reason" id="decline-reason" label="Reason shown to the patient" maxlength="255" rows="2" required help="Do not include medical details." />
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Decline</button>
                                    </form>
                                </details>
                            @elseif ($canCancel)
                                <details @if ($errors->has('reason') && old('_action') === 'cancel') open @endif>
                                    <summary class="text-danger">Cancel appointment</summary>
                                    <form method="POST" action="{{ route('staff.appointments.cancel', $appointment) }}" class="mt-2" data-confirm="Cancel this appointment? The patient will be notified." data-confirm-button="Cancel appointment">
                                        @csrf
                                        <input type="hidden" name="_action" value="cancel">
                                        <x-textarea name="reason" id="cancel-reason" label="Reason shown to the patient" maxlength="255" rows="2" required help="Do not include medical details." />
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel appointment</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                @endif
            @endcan

            <div class="card">
                <div class="card-header">History</div>
                <div class="card-body">
                    <x-status-history :changes="$appointment->statusChanges->sortBy('id')" />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
