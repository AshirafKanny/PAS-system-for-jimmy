@php($rules = app(\App\Support\BookingRules::class)->all())
<x-layouts.public title="Terms of use">
    <x-page-intro title="Terms of use" subtitle="The rules that apply when you use online booking." />

    <div class="container pb-5">
        <div class="prose">
            <h2 class="mt-0">About the service</h2>
            <p>
                Online booking is provided by {{ $facility->name() }} so that patients can request, reschedule and cancel appointments.
                A pending request holds the time for you while staff review it. It becomes a booked appointment once it is confirmed.
            </p>

            <h2>Not for emergencies</h2>
            <p>Do not use online booking for urgent or emergency care. Go to the nearest health facility.</p>

            <h2>Your account</h2>
            <ul>
                <li>Use your own details and keep your password private.</li>
                <li>Do not attempt to access other people's accounts or appointments.</li>
                <li>Accounts that are misused may be deactivated by an administrator.</li>
            </ul>

            <h2>Booking rules</h2>
            <ul>
                <li>You can hold up to {{ $rules['max_active_per_patient'] }} upcoming appointments at a time.</li>
                <li>Bookings must be made at least {{ $rules['min_notice_hours'] }} {{ Str::plural('hour', $rules['min_notice_hours']) }} in advance and no more than {{ $rules['max_advance_days'] }} days ahead.</li>
                <li>You can cancel online up to {{ $rules['cancellation_cutoff_hours'] }} hours, and reschedule up to {{ $rules['reschedule_cutoff_hours'] }} hours, before the appointment.</li>
                <li>The facility may decline, reschedule or cancel an appointment. You will be notified with a reason.</li>
            </ul>
        </div>
    </div>
</x-layouts.public>
