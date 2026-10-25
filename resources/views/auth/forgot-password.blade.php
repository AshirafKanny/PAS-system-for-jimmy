<x-auth-card title="Reset your password" subtitle="Enter your email address and we will send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email address" autocomplete="username" required autofocus />
        <button type="submit" class="btn btn-primary w-100">Send reset link</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}">Back to sign in</a>
    </x-slot:footer>
</x-auth-card>
