@props(['title' => null])
<x-layouts.base :title="$title">
    <header class="site-header">
        <nav class="navbar navbar-expand-md" aria-label="Main">
            <div class="container">
                <a class="brand me-4" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true">{{ $facility->initials() }}</span>
                    <span class="brand-name">{{ $facility->shortName() }}</span>
                </a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#public-nav" aria-controls="public-nav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="public-nav">
                    <ul class="navbar-nav me-auto">
                        <x-nav-link route="services">Services</x-nav-link>
                        <x-nav-link route="how-it-works">How it works</x-nav-link>
                        <x-nav-link route="about">About</x-nav-link>
                        <x-nav-link route="contact">Contact</x-nav-link>
                    </ul>
                    <div class="d-flex gap-2 py-3 py-md-0">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary">Open my dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary">Sign in</a>
                            <a href="{{ route('register') }}" class="btn btn-primary">Book an appointment</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" tabindex="-1">
        @if (session()->hasAny(['success', 'error', 'status']))
            <div class="container pt-4">
                <x-flash />
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <a class="brand mb-3" href="{{ route('home') }}">
                        <span class="brand-mark" aria-hidden="true">{{ $facility->initials() }}</span>
                        <span class="brand-name">{{ $facility->name() }}</span>
                    </a>
                    <p class="mb-0 pe-lg-5">
                        {{ $facility->get('facility_about') ?? 'Book, reschedule and track your clinic appointments online.' }}
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h2>Patients</h2>
                    <ul>
                        <li><a href="{{ route('services') }}">Services</a></li>
                        <li><a href="{{ route('how-it-works') }}">How it works</a></li>
                        @guest
                            <li><a href="{{ route('register') }}">Create account</a></li>
                            <li><a href="{{ route('login') }}">Sign in</a></li>
                        @endguest
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h2>Information</h2>
                    <ul>
                        <li><a href="{{ route('about') }}">About</a></li>
                        <li><a href="{{ route('contact') }}">Contact</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy notice</a></li>
                        <li><a href="{{ route('terms') }}">Terms of use</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h2>Contact</h2>
                    <ul>
                        @if ($phone = $facility->get('facility_phone'))
                            <li><a href="{{ $facility->telLink($phone) }}">{{ $phone }}</a></li>
                        @endif
                        @if ($email = $facility->get('facility_email'))
                            <li><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                        @endif
                        @if ($address = $facility->get('facility_address'))
                            <li>{{ $address }}</li>
                        @endif
                        @unless ($facility->hasContactDetails())
                            <li><a href="{{ route('contact') }}">Contact and help</a></li>
                        @endunless
                    </ul>
                </div>
            </div>
            <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
                <span>&copy; {{ now()->year }} {{ $facility->name() }}</span>
                <span>Online booking does not replace emergency care.</span>
            </div>
        </div>
    </footer>
</x-layouts.base>
