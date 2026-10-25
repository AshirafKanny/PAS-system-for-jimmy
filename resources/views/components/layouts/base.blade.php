@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a href="#main" class="skip-link">Skip to main content</a>

    <div class="prototype-notice py-1">
        <div class="container">
            Academic prototype. Not an official service of any health facility. Use made-up details only &mdash; never real medical information.
        </div>
    </div>

    {{ $nav }}

    <main id="main" class="py-4" tabindex="-1">
        <div class="container">
            <x-flash />
        </div>
        {{ $slot }}
    </main>

    <footer class="site-footer py-3 mt-4">
        <div class="container d-flex flex-column flex-md-row gap-2 justify-content-between">
            <span>{{ config('app.name') }} &middot; Final-year project prototype</span>
            <nav aria-label="Footer" class="d-flex gap-3">
                <a href="{{ route('privacy') }}">Privacy notice</a>
                <a href="{{ route('terms') }}">Terms of use</a>
                <a href="{{ route('contact') }}">Contact</a>
            </nav>
        </div>
    </footer>

    <div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="confirm-modal-title">Please confirm</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" data-confirm-message></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Go back</button>
                    <button type="button" class="btn btn-danger" data-confirm-accept>Confirm</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
