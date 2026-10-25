<x-layouts.app title="Add closure">
    <x-page-header title="Add closure" :back="route('admin.closures.index')" back-label="Closures" />

    @if ($affected->isNotEmpty())
        <div class="alert alert-warning" role="alert">
            <p class="fw-semibold mb-2">{{ $affected->count() }} existing {{ Str::plural('appointment', $affected->count()) }} fall within this closure:</p>
            <ul class="small mb-2">
                @foreach ($affected->take(15) as $appointment)
                    <li><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->reference }}</a> &middot; {{ $appointment->starts_at->format('D j M, H:i') }} &middot; {{ $appointment->service->name }} &middot; {{ $appointment->patient->name }}</li>
                @endforeach
            </ul>
            <p class="small mb-0">Saving the closure will not cancel them. Tick the confirmation box below to continue, then reschedule or cancel these appointments individually so each patient is notified.</p>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.closures.store') }}" novalidate>
                        @csrf
                        <x-select name="service_id" label="Applies to" :options="$services" placeholder="All services" />
                        <div class="row">
                            <div class="col-sm-6"><x-input name="start_date" type="date" label="First day" :min="today()->toDateString()" required /></div>
                            <div class="col-sm-6"><x-input name="end_date" type="date" label="Last day" :min="today()->toDateString()" required /></div>
                        </div>

                        <div class="form-check mb-3">
                            <input type="hidden" name="all_day" value="0">
                            <input class="form-check-input" type="checkbox" name="all_day" id="all_day" value="1" @checked(old('all_day', '1') === '1')>
                            <label class="form-check-label" for="all_day">Whole day(s)</label>
                        </div>

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">Or a part of the day <span class="text-muted small">(ignored when “Whole day(s)” is ticked)</span></legend>
                            <div class="row">
                                <div class="col-6"><x-input name="start_time" type="time" label="From" /></div>
                                <div class="col-6"><x-input name="end_time" type="time" label="Until" /></div>
                            </div>
                        </fieldset>

                        <x-input name="reason" label="Reason" maxlength="255" required help="For example: Public holiday, staff training." />

                        @if ($affected->isNotEmpty())
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="confirm_affected" id="confirm_affected" value="1" required>
                                <label class="form-check-label" for="confirm_affected">I understand {{ $affected->count() }} existing {{ Str::plural('appointment', $affected->count()) }} will not be changed automatically.</label>
                            </div>
                        @endif

                        <button type="submit" class="btn btn-primary">Save closure</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
