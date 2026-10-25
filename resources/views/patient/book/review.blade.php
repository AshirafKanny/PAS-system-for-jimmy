<x-layouts.app title="Review your request">
    <x-page-header title="Review your request" :back="route('patient.book.slots', [$service, 'date' => $slot->start->toDateString()])" back-label="Choose a different time" />
    @include('patient.book.steps', ['current' => 3])

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <dl class="details mb-4">
                        <dt>Service</dt>
                        <dd>{{ $service->name }}</dd>
                        <dt>Date</dt>
                        <dd>{{ $slot->start->format('l j F Y') }}</dd>
                        <dt>Time</dt>
                        <dd class="font-tabular">{{ $slot->start->format('H:i') }} &ndash; {{ $slot->end->format('H:i') }}</dd>
                        <dt>Name</dt>
                        <dd>{{ auth()->user()->name }}</dd>
                    </dl>

                    <form method="POST" action="{{ route('patient.book.store', $service) }}" novalidate>
                        @csrf
                        <input type="hidden" name="starts_at" value="{{ $slot->start->format('Y-m-d\TH:i') }}">
                        <x-textarea name="patient_note" label="Anything staff should know? (optional)" maxlength="500"
                            help="Practical information only, such as access needs or a preferred language. Please do not include medical details." />

                        <div class="alert alert-light border small">
                            @if ($requiresApproval)
                                Your request will be <strong>pending</strong> until staff confirm it. The time is held for you in the meantime.
                            @else
                                Your appointment will be <strong>confirmed</strong> straight away.
                            @endif
                            You can cancel online up to {{ $rules['cancellation_cutoff_hours'] }} hours before the start time.
                        </div>

                        <button type="submit" class="btn btn-primary">{{ $requiresApproval ? 'Send request' : 'Book appointment' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
