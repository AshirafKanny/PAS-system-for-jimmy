<x-layouts.app title="Account settings">
    <x-page-header title="Account settings" />

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Your details</div>
                <div class="card-body">
                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <div class="alert alert-warning small">Your email address has not been confirmed yet. Check your inbox for the link.</div>
                    @endif
                    <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-input name="name" label="Full name" :value="$user->name" bag="updateProfileInformation" autocomplete="name" required />
                        <x-input name="email" type="email" label="Email address" :value="$user->email" bag="updateProfileInformation" autocomplete="email" required help="Changing it means you will need to confirm the new address." />
                        <x-input name="phone" type="tel" label="Phone number" :value="$user->phone" bag="updateProfileInformation" autocomplete="tel" :required="$user->isPatient()" />
                        @if ($user->isPatient())
                            <div class="row">
                                <div class="col-sm-6">
                                    <x-input name="date_of_birth" type="date" label="Date of birth" :value="$user->patientProfile?->date_of_birth?->toDateString()" bag="updateProfileInformation" required />
                                </div>
                                <div class="col-sm-6">
                                    <x-input name="clinic_number" label="Clinic number (optional)" :value="$user->patientProfile?->clinic_number" bag="updateProfileInformation" help="If you already have one from the facility." />
                                </div>
                            </div>
                        @endif
                        <button type="submit" class="btn btn-primary">Save details</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Change password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-input name="current_password" type="password" label="Current password" bag="updatePassword" autocomplete="current-password" required />
                        <x-input name="password" type="password" label="New password" bag="updatePassword" autocomplete="new-password" required help="At least 8 characters, with letters and numbers." />
                        <x-input name="password_confirmation" type="password" label="Confirm new password" bag="updatePassword" autocomplete="new-password" required />
                        <button type="submit" class="btn btn-outline-primary">Change password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
