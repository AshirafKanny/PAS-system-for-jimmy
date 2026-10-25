<x-auth-card title="Sign in">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email address" autocomplete="username" required autofocus />
        <x-input name="password" type="password" label="Password" autocomplete="current-password" required />

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Keep me signed in</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100">Sign in</button>
    </form>

    <x-slot:footer>
        New patient? <a href="{{ route('register') }}">Create an account</a>
    </x-slot:footer>
</x-auth-card>
