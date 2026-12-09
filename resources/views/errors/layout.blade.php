<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ $facility->name() }}</title>
    @vite(['resources/scss/app.scss'])
</head>
<body>
    <main id="main" class="error-page">
        <div>
            <a class="brand mb-5" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">{{ $facility->initials() }}</span>
                <span class="brand-name">{{ $facility->shortName() }}</span>
            </a>
            <p class="error-code font-tabular">Error @yield('code')</p>
            <h1 class="mb-3">@yield('title')</h1>
            <p>@yield('message')</p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="{{ url('/') }}" class="btn btn-primary">Go to the home page</a>
                @if ($phone = $facility->get('facility_phone'))
                    <a href="{{ $facility->telLink($phone) }}" class="btn btn-outline-secondary">Call {{ $phone }}</a>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
