<x-layouts.app title="Booking rules">
    <x-page-header title="Booking rules" subtitle="Apply to all services. Changes affect new bookings and changes only." />

    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="card" novalidate>
                @csrf
                @method('PUT')
                <div class="card-body">
                    <fieldset class="mb-4">
                        <legend class="h6">When a patient books</legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="approval_mode" id="approval_manual" value="manual" @checked(old('approval_mode', $rules['approval_mode']) === 'manual')>
                            <label class="form-check-label" for="approval_manual">Staff must confirm each request <span class="text-muted">(appointment starts as Pending)</span></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="approval_mode" id="approval_auto" value="auto" @checked(old('approval_mode', $rules['approval_mode']) === 'auto')>
                            <label class="form-check-label" for="approval_auto">Confirm automatically if the time is free</label>
                        </div>
                    </fieldset>

                    <h2 class="h6">Booking window</h2>
                    <div class="row">
                        <div class="col-sm-6"><x-input name="min_notice_hours" type="number" label="Minimum notice (hours)" :value="$rules['min_notice_hours']" min="0" max="168" required help="How soon before a slot it can still be booked." /></div>
                        <div class="col-sm-6"><x-input name="max_advance_days" type="number" label="Furthest ahead (days)" :value="$rules['max_advance_days']" min="1" max="365" required /></div>
                    </div>

                    <h2 class="h6 mt-2">Changes by patients</h2>
                    <div class="row">
                        <div class="col-sm-6"><x-input name="cancellation_cutoff_hours" type="number" label="Cancel online until (hours before)" :value="$rules['cancellation_cutoff_hours']" min="0" max="168" required /></div>
                        <div class="col-sm-6"><x-input name="reschedule_cutoff_hours" type="number" label="Reschedule online until (hours before)" :value="$rules['reschedule_cutoff_hours']" min="0" max="168" required /></div>
                    </div>

                    <h2 class="h6 mt-2">Limits and reminders</h2>
                    <div class="row">
                        <div class="col-sm-6"><x-input name="max_active_per_patient" type="number" label="Upcoming appointments per patient" :value="$rules['max_active_per_patient']" min="1" max="20" required /></div>
                        <div class="col-sm-6"><x-input name="reminder_hours_before" type="number" label="Send reminder (hours before)" :value="$rules['reminder_hours_before']" min="1" max="168" required /></div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Save rules</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
