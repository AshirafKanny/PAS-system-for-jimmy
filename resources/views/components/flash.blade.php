@php
    // Fortify reports outcomes as status codes; translate them for the user.
    $statusMessages = [
        'verification-link-sent' => 'A new verification link has been issued.',
        'profile-information-updated' => 'Your profile has been updated.',
        'password-updated' => 'Your password has been changed.',
    ];
    $status = session('status');
    $success = session('success') ?? ($status ? ($statusMessages[$status] ?? $status) : null);

    // On a local install without a mail server nothing leaves the computer, so say so rather than implying delivery.
    $mailIsLogged = app()->isLocal() && in_array(config('mail.default'), ['log', 'array'], true);
    $sentEmail = in_array($status, ['verification-link-sent'], true) || str_contains((string) $status, 'password reset link');
@endphp

@if ($mailIsLogged && $sentEmail)
    <div class="alert alert-warning d-flex gap-2 align-items-start" role="note">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <div>No mail server is configured on this installation, so the email was written to <code>storage/logs/laravel.log</code>. Open the link from there, or set the <code>MAIL_*</code> values in <code>.env</code> to send real email.</div>
    </div>
@endif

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
