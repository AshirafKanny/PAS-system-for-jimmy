<x-layouts.public title="About">
    <div class="container">
        <x-page-header title="About this system" />

        <div class="prose">
            <p>
                This is a prototype online appointment scheduling system developed as a final-year software engineering project.
                The study uses the Joint Clinical Research Centre (JCRC), Lubowa, Uganda as its case study for understanding how patients and staff schedule appointments.
            </p>
            <p>
                <strong>It is not an official system of JCRC</strong>, and JCRC has not approved, adopted or endorsed it.
                Services, opening hours and all patient records shown in demonstrations are sample data created for testing.
            </p>

            <h2>What it is designed to do</h2>
            <ul>
                <li>Let patients see free appointment times and request a booking remotely.</li>
                <li>Prevent double bookings by checking capacity on the server at the moment of booking.</li>
                <li>Give staff one place to review, confirm, reschedule and track appointments.</li>
                <li>Give administrators control over services, opening hours, closures and booking rules.</li>
                <li>Keep a record of who changed what, and when.</li>
            </ul>

            <h2>What it deliberately does not do</h2>
            <p>
                It does not store diagnoses, treatment details, test results or any other clinical information.
                Its scope is limited to appointment scheduling.
            </p>
        </div>
    </div>
</x-layouts.public>
