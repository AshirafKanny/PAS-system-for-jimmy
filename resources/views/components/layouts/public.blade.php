@props(['title' => null])
<x-layouts.base :title="$title">
    <x-slot:nav>
        <nav class="navbar navbar-expand-md navbar-app" aria-label="Main">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true"><i class="bi bi-calendar2-check"></i></span>
                    {{ config('app.name') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-nav" aria-controls="public-nav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="public-nav">
                    <ul class="navbar-nav me-auto">
                        <x-nav-link route="services">Services</x-nav-link>
                        <x-nav-link route="how-it-works">How booking works</x-nav-link>
                        <x-nav-link route="about">About</x-nav-link>
                        <x-nav-link route="contact">Contact</x-nav-link>
                    </ul>
                    <div class="d-flex gap-2 py-2 py-md-0">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Go to my dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">Sign in</a>
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Create account</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </x-slot:nav>

    {{ $slot }}
</x-layouts.base>
