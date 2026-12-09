<x-layouts.public title="About">
    <x-page-intro :title="'About '.$facility->name()" :subtitle="$facility->get('facility_about') ?? 'Online booking for clinic appointments, so you can choose a time that suits you and keep track of it.'" />

    <div class="container pb-5">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="prose">
                    <p class="mt-0">
                        This service lets patients request clinic appointments online instead of phoning or queuing at reception.
                        You choose a service, see the times that are genuinely free, and receive a reference number straight away.
                        Our scheduling team reviews each request and you are notified as soon as it is confirmed or changed.
                    </p>

                    <h2>What you can do online</h2>
                    <ul>
                        <li>See free appointment times for each service and request one.</li>
                        <li>Follow every request from submission to confirmation.</li>
                        <li>Reschedule or cancel within the allowed time, so the slot can go to another patient.</li>
                        <li>Receive notifications and a reminder before each confirmed appointment.</li>
                    </ul>

                    <h2>What the system does not hold</h2>
                    <p>
                        Online booking handles appointment times only. It does not store diagnoses, test results, prescriptions
                        or any other clinical information. These stay with your care team.
                    </p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h6 mb-3">How we keep bookings fair and reliable</h2>
                        <ul class="list-unstyled d-grid gap-3 mb-0 small">
                            <li class="d-flex gap-2"><i class="bi bi-check2-circle text-primary" aria-hidden="true"></i><span>Each time slot holds a fixed number of patients, checked at the moment you book, so it can never be double-booked.</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-check2-circle text-primary" aria-hidden="true"></i><span>Holidays and closures are removed from the calendar automatically.</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-check2-circle text-primary" aria-hidden="true"></i><span>Every change to an appointment is recorded: who made it, when and why.</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-check2-circle text-primary" aria-hidden="true"></i><span>Only you and authorised staff can see your appointments.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
