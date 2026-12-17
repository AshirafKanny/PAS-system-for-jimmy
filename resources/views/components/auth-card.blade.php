@props(['title', 'subtitle' => null, 'wide' => false])
<x-layouts.base :title="$title">
    <div class="auth-shell">
        <aside class="auth-aside" aria-hidden="true">
            <img class="auth-aside-photo" src="{{ asset('images/jcrc-entrance.jpg') }}" alt="" width="810" height="1080">
            <a class="brand" href="{{ route('home') }}" tabindex="-1">
                <span class="brand-mark">{{ $facility->initials() }}</span>
                <span class="brand-name">{{ $facility->name() }}</span>
            </a>
            <div class="auth-aside-body">
                <h2>Your clinic appointments, in one place.</h2>
                <ul>
                    <li><i class="bi bi-calendar-check"></i><span>See the times that are actually free and request one in a few steps.</span></li>
                    <li><i class="bi bi-bell"></i><span>Get notified as soon as staff confirm or change your appointment.</span></li>
                    <li><i class="bi bi-arrow-repeat"></i><span>Reschedule or cancel online without phoning reception.</span></li>
                </ul>
            </div>
            <div class="auth-aside-foot">
                <span>&copy; {{ now()->year }} {{ $facility->name() }}</span>
                <span><i class="bi bi-geo-alt me-1"></i>Joint Clinical Research Centre (JCRC)</span>
            </div>
        </aside>

        <main id="main" class="auth-main" tabindex="-1">
            <div class="auth-top">
                <a class="brand d-lg-none" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true">{{ $facility->initials() }}</span>
                    <span class="brand-name">{{ $facility->shortName() }}</span>
                </a>
                <a href="{{ route('home') }}" class="small text-muted ms-auto"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to website</a>
            </div>

            <div @class(['auth-form', 'is-wide' => $wide])>
                <h1>{{ $title }}</h1>
                @if ($subtitle)
                    <p class="auth-subtitle">{{ $subtitle }}</p>
                @else
                    <div class="mb-4"></div>
                @endif

                <x-flash />
                {{ $slot }}

                @isset($footer)
                    <p class="auth-foot">{{ $footer }}</p>
                @endisset
            </div>
        </main>
    </div>
</x-layouts.base>
