@php($rules = app(\App\Support\BookingRules::class)->all())
<x-layouts.public title="Terms of use">
    <div class="container">
        <x-page-header title="Terms of use" />

        <div class="prose">
            <h2>About the service</h2>
            <p>
                This website is a prototype built for academic purposes. It is not operated by, or on behalf of, any health facility,
                and appointments made here are not real appointments.
            </p>

            <h2>Not for emergencies</h2>
            <p>Do not use this system for urgent or emergency care.</p>

            <h2>Your account</h2>
            <ul>
                <li>Use your own details and keep your password private.</li>
                <li>Do not attempt to access other people's accounts or appointments.</li>
                <li>Accounts that are misused may be deactivated by an administrator.</li>
            </ul>

            <h2>Booking rules</h2>
            <ul>
                <li>You can hold up to {{ $rules['max_active_per_patient'] }} upcoming appointments at a time.</li>
                <li>Bookings must be made at least {{ $rules['min_notice_hours'] }} hour(s) in advance and no more than {{ $rules['max_advance_days'] }} days ahead.</li>
                <li>You can cancel online up to {{ $rules['cancellation_cutoff_hours'] }} hours, and reschedule up to {{ $rules['reschedule_cutoff_hours'] }} hours, before the appointment.</li>
                <li>The facility may decline, reschedule or cancel an appointment. You will be notified with a reason.</li>
            </ul>
        </div>
    </div>
</x-layouts.public>
