<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss'])
</head>
<body>
    <main id="main" class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 text-center">
                    <p class="text-muted font-tabular mb-1">Error @yield('code')</p>
                    <h1 class="h3 mb-3">@yield('title')</h1>
                    <p class="text-muted mb-4">@yield('message')</p>
                    <a href="{{ url('/') }}" class="btn btn-primary">Go to the home page</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
