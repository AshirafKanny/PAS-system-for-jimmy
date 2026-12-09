@props(['label', 'value', 'icon' => null, 'tone' => null])
<div {{ $attributes->class(['card stat h-100']) }}>
    <div class="card-body">
        <div class="stat-head">
            <span class="stat-label">{{ $label }}</span>
            @if ($icon)
                <span @class(['stat-icon', 'tone-'.$tone => $tone]) aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
            @endif
        </div>
        <div class="stat-value">{{ $value }}</div>
        @if ($slot->isNotEmpty())
            <div class="stat-foot">{{ $slot }}</div>
        @endif
    </div>
</div>
