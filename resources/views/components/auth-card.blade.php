@props(['title', 'subtitle' => null, 'wide' => false])
<x-layouts.public :title="$title">
    <div class="container">
        <div class="row justify-content-center">
            <div @class(['col-sm-10', 'col-md-8 col-lg-6' => $wide, 'col-md-6 col-lg-4' => ! $wide])>
                <div class="card">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-1">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="text-muted mb-4">{{ $subtitle }}</p>
                        @else
                            <div class="mb-3"></div>
                        @endif
                        {{ $slot }}
                    </div>
                </div>
                @isset($footer)
                    <p class="text-center mt-3">{{ $footer }}</p>
                @endisset
            </div>
        </div>
    </div>
</x-layouts.public>
