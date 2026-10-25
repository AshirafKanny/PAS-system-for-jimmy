<x-auth-card title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" label="Email address" :value="$request->email" autocomplete="username" required />
        <x-input name="password" type="password" label="New password" autocomplete="new-password" required autofocus help="At least 8 characters, with letters and numbers." />
        <x-input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-100">Save new password</button>
    </form>
</x-auth-card>
