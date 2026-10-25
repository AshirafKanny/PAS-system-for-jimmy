@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])
<div class="page-header">
    @if ($back)
        <a href="{{ $back }}" class="small d-inline-block mb-2"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $backLabel }}</a>
    @endif
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2">
        <div>
            <h1>{{ $title }}</h1>
            @if ($subtitle)
                <p>{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
