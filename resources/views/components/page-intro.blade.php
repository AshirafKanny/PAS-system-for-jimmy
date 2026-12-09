@props(['title', 'subtitle' => null])
<div class="page-intro">
    <div class="container">
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p>{{ $subtitle }}</p>
        @endif
    </div>
</div>
