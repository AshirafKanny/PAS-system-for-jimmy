@php
    // Fortify reports outcomes as status codes; translate them for the user.
    $statusMessages = [
        'verification-link-sent' => 'A new verification link has been sent to your email address.',
        'profile-information-updated' => 'Your profile has been updated.',
        'password-updated' => 'Your password has been changed.',
    ];
    $status = session('status');
    $success = session('success') ?? ($status ? ($statusMessages[$status] ?? $status) : null);
@endphp

@if ($success)
    <div class="alert alert-success d-flex gap-2 align-items-start" role="status">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <div>{{ $success }}</div>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif
