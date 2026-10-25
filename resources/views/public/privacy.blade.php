<x-layouts.public title="Privacy notice">
    <div class="container">
        <x-page-header title="Privacy notice" subtitle="How this prototype handles personal information." />

        <div class="prose">
            <div class="alert alert-warning" role="note">
                This is an academic prototype. Use made-up details when trying it out. Do not enter real health information.
            </div>

            <h2>What we collect</h2>
            <ul>
                <li><strong>Account details:</strong> your name, email address, phone number, date of birth and password (stored only as a one-way hash).</li>
                <li><strong>Optional:</strong> an existing clinic number, if you choose to add one to your profile.</li>
                <li><strong>Appointment records:</strong> the service, date and time, status, and any short note you add when booking.</li>
                <li><strong>Security records:</strong> sign-in times, IP address and browser type, and a log of important actions such as bookings and cancellations.</li>
            </ul>

            <h2>What we do not collect</h2>
            <p>
                We do not ask for diagnoses, HIV status, test results, prescriptions or treatment information.
                The note field on a booking is for practical information only (for example, "I need wheelchair access"); please do not use it for medical details.
            </p>

            <h2>Why we use it</h2>
            <ul>
                <li>To create and manage your appointments and tell you about changes to them.</li>
                <li>To let staff contact you about an appointment if necessary.</li>
                <li>To prevent misuse and keep a record of changes for accountability.</li>
                <li>To produce anonymous summary figures, such as the number of appointments per day.</li>
            </ul>

            <h2>Who can see it</h2>
            <ul>
                <li>You can see only your own account and appointments.</li>
                <li>Scheduling staff can see appointment details and the contact information needed to manage them.</li>
                <li>Administrators can manage accounts and see the activity log.</li>
            </ul>
            <p>Report exports include names but not phone numbers or email addresses. Emails we send contain only the reference, service, date and time.</p>

            <h2>How long we keep it</h2>
            <p>
                Appointment records are kept for the life of the prototype so that history and reports remain accurate.
                If an account is deactivated, its appointment history is kept but it can no longer be used to sign in.
                A formal retention period would need to be agreed with the facility before any real use.
            </p>

            <h2>Your rights</h2>
            <p>
                Uganda's Data Protection and Privacy Act, 2019 gives individuals rights over their personal data, including the right to access it and to have inaccurate data corrected.
                You can view and correct your details on your account settings page at any time. For other requests, contact the system administrator.
            </p>

            <h2>Security</h2>
            <p>
                Access is restricted by role and checked on the server for every request. Passwords are hashed, sessions are encrypted,
                repeated failed sign-ins are slowed down, and important changes are recorded in an audit log.
            </p>
        </div>
    </div>
</x-layouts.public>
