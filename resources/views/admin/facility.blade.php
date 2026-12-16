<x-layouts.app title="Facility details">
    <x-page-header title="Facility details" subtitle="Shown to patients on the public website, in emails and on the contact page." />

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('admin.facility.update') }}" class="card" novalidate>
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 class="form-section-title">Identity</h2>
                    <div class="row">
                        <div class="col-md-8"><x-input name="facility_name" label="Facility name" :value="$details['facility_name']" maxlength="120" required help="Appears in the header, page titles and emails." /></div>
                        <div class="col-md-4"><x-input name="facility_short_name" label="Short name" :value="$details['facility_short_name']" maxlength="40" help="Optional. Used where space is limited." /></div>
                    </div>
                    <x-textarea name="facility_about" label="Short description" :value="$details['facility_about']" maxlength="255" rows="2" help="One or two sentences for the home and about pages." />

                    <h2 class="form-section-title">Contact</h2>
                    <div class="row">
                        <div class="col-md-6"><x-input name="facility_phone" type="tel" label="Telephone" :value="$details['facility_phone']" maxlength="30" autocomplete="off" /></div>
                        <div class="col-md-6"><x-input name="facility_email" type="email" label="Email" :value="$details['facility_email']" maxlength="120" autocomplete="off" /></div>
                    </div>
                    <x-input name="facility_address" label="Address" :value="$details['facility_address']" maxlength="255" />
                    <x-input name="facility_reception_hours" label="Reception hours" :value="$details['facility_reception_hours']" maxlength="255" help="For example: Monday to Friday 08:00–17:00, Saturday 09:00–13:00" />
                    <x-input name="facility_emergency_phone" type="tel" label="Emergency telephone" :value="$details['facility_emergency_phone']" maxlength="30" autocomplete="off" help="Shown with the advice not to use online booking for emergencies." />

                    <h2 class="form-section-title">Staff alerts</h2>
                    <x-input name="request_alert_email" type="email" label="Email for new requests" :value="$details['request_alert_email']" maxlength="120" autocomplete="off" help="An email is sent here every time a patient books online. Not shown to patients. Leave empty to turn alerts off." />
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Save details</button>
                </div>
            </form>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">Where these appear</div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item">Website header and footer</li>
                    <li class="list-group-item">Home, about and contact pages</li>
                    <li class="list-group-item">Appointment emails and reminders</li>
                    <li class="list-group-item">Patient appointment pages, when a change must be made by phone</li>
                </ul>
                <div class="card-body small text-muted border-top">Leave a field empty to hide it.</div>
            </div>
        </div>
    </div>
</x-layouts.app>
