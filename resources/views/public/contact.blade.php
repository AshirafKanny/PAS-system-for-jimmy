<x-layouts.public title="Contact">
    <div class="container">
        <x-page-header title="Contact" />

        <div class="prose">
            <div class="alert alert-warning" role="note">
                Facility contact details have not yet been confirmed for this prototype, so none are listed. They will be added only once verified.
            </div>

            <table class="table">
                <tbody>
                    <tr><th scope="row" class="w-25">Telephone</th><td class="text-muted">Not yet confirmed</td></tr>
                    <tr><th scope="row">Email</th><td class="text-muted">Not yet confirmed</td></tr>
                    <tr><th scope="row">Address</th><td class="text-muted">Not yet confirmed</td></tr>
                    <tr><th scope="row">Reception hours</th><td class="text-muted">Not yet confirmed</td></tr>
                </tbody>
            </table>

            <h2>Help with your appointment</h2>
            <p>
                If you are signed in, you can see the status of every appointment and any message from staff on your
                <a href="{{ route('login') }}">appointments page</a>. Notifications about changes appear under the bell icon.
            </p>

            <h2>Emergencies</h2>
            <p>Do not use this system for urgent medical problems. Go to the nearest health facility.</p>
        </div>
    </div>
</x-layouts.public>
