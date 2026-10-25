<x-auth-card title="Confirm your email address">
    <p>
        We sent a confirmation link to <strong>{{ auth()->user()->email }}</strong>.
        Open it to activate booking on your account.
    </p>
    <p class="text-muted small">Can't find it? Check your spam folder, or request a new link.</p>

    <form method="POST" action="{{ route('verification.send') }}" class="mb-2">
        @csrf
        <button type="submit" class="btn btn-primary w-100">Send a new link</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-link w-100">Sign out</button>
    </form>
</x-auth-card>
