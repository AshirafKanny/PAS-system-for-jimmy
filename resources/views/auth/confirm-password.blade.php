<x-auth-card title="Confirm your password" subtitle="For your security, please enter your password to continue.">
    <form method="POST" action="{{ route('password.confirm') }}" novalidate>
        @csrf
        <x-input name="password" type="password" label="Password" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn btn-primary w-100">Continue</button>
    </form>
</x-auth-card>
