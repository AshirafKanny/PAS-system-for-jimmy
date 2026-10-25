<x-auth-card title="Create a patient account" subtitle="You will use this account to request and manage appointments." wide>
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <x-input name="name" label="Full name" autocomplete="name" required autofocus />
        <div class="row">
            <div class="col-sm-6">
                <x-input name="email" type="email" label="Email address" autocomplete="email" required help="We send a link to confirm it." />
            </div>
            <div class="col-sm-6">
                <x-input name="phone" type="tel" label="Phone number" autocomplete="tel" required help="For example 0772 123456." />
            </div>
        </div>
        <x-input name="date_of_birth" type="date" label="Date of birth" autocomplete="bday" required max="{{ now()->subDay()->toDateString() }}" help="Helps staff confirm your identity at the facility." />
        <div class="row">
            <div class="col-sm-6">
                <x-input name="password" type="password" label="Password" autocomplete="new-password" required help="At least 8 characters, with letters and numbers." />
            </div>
            <div class="col-sm-6">
                <x-input name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" required />
            </div>
        </div>

        <div class="form-check mb-3">
            <input @class(['form-check-input', 'is-invalid' => $errors->has('privacy_consent')]) type="checkbox" name="privacy_consent" id="privacy_consent" value="1" @checked(old('privacy_consent')) required>
            <label class="form-check-label" for="privacy_consent">
                I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">privacy notice</a> and agree to my details being used to manage my appointments.
            </label>
            @error('privacy_consent')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Create account</button>
    </form>

    <x-slot:footer>
        Already registered? <a href="{{ route('login') }}">Sign in</a>
    </x-slot:footer>
</x-auth-card>
