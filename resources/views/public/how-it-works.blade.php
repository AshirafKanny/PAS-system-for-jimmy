@php($rules = app(\App\Support\BookingRules::class)->all())
<x-layouts.public title="How booking works">
    <x-page-intro title="How booking works" subtitle="From creating your account to attending your appointment." />

    <div class="container pb-5">
        <div class="prose">
            <ol class="d-grid gap-3 ps-3">
                <li>
                    <strong>Create an account and verify your email.</strong>
                    You need a name, email address, phone number and date of birth. We send a link to confirm your email address before you can book.
                </li>
                <li>
                    <strong>Choose a service.</strong>
                    Each service has its own appointment length and opening hours.
                </li>
                <li>
                    <strong>Pick a date and time.</strong>
                    Only free times are shown. You can book from {{ $rules['min_notice_hours'] }} {{ Str::plural('hour', $rules['min_notice_hours']) }} ahead up to {{ $rules['max_advance_days'] }} days ahead.
                </li>
                <li>
                    <strong>Review and send your request.</strong>
                    You receive a reference number straight away.
                    @if ($rules['approval_mode'] === 'manual')
                        Staff then review the request; you are notified when it is confirmed or if it cannot be accepted.
                    @else
                        Your appointment is confirmed immediately.
                    @endif
                </li>
                <li>
                    <strong>Manage your appointment.</strong>
                    You can reschedule up to {{ $rules['reschedule_cutoff_hours'] }} hours before and cancel up to {{ $rules['cancellation_cutoff_hours'] }} hours before the start time. After that, please <a href="{{ route('contact') }}">contact reception</a>.
                </li>
            </ol>

            <h2>Appointment statuses</h2>
            <dl class="details">
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::Pending" /></dt>
                <dd>Your request has been received and is waiting for staff to review it. The time is held for you.</dd>
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::Confirmed" /></dt>
                <dd>Your appointment is booked.</dd>
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::Declined" /></dt>
                <dd>Staff could not accept the request. The reason is shown on the appointment page.</dd>
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::Cancelled" /></dt>
                <dd>The appointment was cancelled by you or by the facility.</dd>
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::Completed" /></dt>
                <dd>You attended the appointment.</dd>
                <dt><x-status-badge :status="\App\Enums\AppointmentStatus::NoShow" /></dt>
                <dd>The appointment was recorded as missed.</dd>
            </dl>
        </div>
    </div>
</x-layouts.public>
