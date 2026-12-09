@props(['title' => null, 'bodyClass' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b6e6e">
    <title>{{ $title ? $title.' · ' : '' }}{{ $facility->name() }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body @class([$bodyClass])>
    <a href="#main" class="skip-link">Skip to main content</a>

    {{ $slot }}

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
