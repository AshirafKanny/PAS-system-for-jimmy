@props(['label', 'value', 'icon', 'tone' => 'teal', 'change' => null, 'unit' => '%', 'good' => 'up', 'spark' => null, 'period' => null, 'compare' => false])
@php
    $direction = $change === null ? null : ($change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'));
    $isGood = $direction === 'flat' ? null : $direction === $good;
@endphp
<div {{ $attributes->class(['card kpi h-100', 'kpi-'.$tone]) }}>
    <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="kpi-label">{{ $label }}</div>
                <div class="kpi-value">{{ $value }}</div>
            </div>
            <span class="kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </div>
        @if ($compare || $spark || $slot->isNotEmpty())
        <div class="d-flex align-items-end justify-content-between gap-2 mt-2">
            <div class="kpi-change">
                @if ($slot->isNotEmpty())
                    {{ $slot }}
                @elseif (! $compare)
                @elseif ($direction === null)
                    <span class="text-muted">No earlier data to compare</span>
                @else
                    <span @class(['kpi-delta', 'is-good' => $isGood === true, 'is-bad' => $isGood === false])>
                        <i class="bi bi-{{ $direction === 'up' ? 'arrow-up-right' : ($direction === 'down' ? 'arrow-down-right' : 'dash') }}" aria-hidden="true"></i>
                        {{ $change > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($change, 1), '0'), '.') }}{{ $unit === '%' ? '%' : ' '.$unit }}
                    </span>
                    <span class="text-muted">{{ $period ?? 'vs previous period' }}</span>
                @endif
            </div>
            @if ($spark)
                <div class="kpi-spark" aria-hidden="true"><canvas data-chart="{{ json_encode($spark) }}"></canvas></div>
            @endif
        </div>
        @endif
    </div>
</div>
