<?php

namespace App\Support;

/**
 * Builds Chart.js configurations as plain arrays, rendered into data-chart attributes.
 * Colours follow the dashboard palette in resources/scss/app.scss.
 */
class Charts
{
    public const TEAL = '#14a39a';

    public const BLUE = '#3b6fd8';

    public const AMBER = '#f2a93b';

    public const ROSE = '#e5566b';

    public const SLATE = '#c6d0d7';

    public const VIOLET = '#7c5cd6';

    /** Outcome groups used in stacked charts, in stacking order. */
    public const OUTCOMES = [
        'attended' => ['Attended', self::BLUE],
        'no_show' => ['No-show', self::ROSE],
        'open' => ['Booked', self::TEAL],
        'not_held' => ['Cancelled or declined', self::SLATE],
    ];

    /** @param  array<int, array{label: string, data: array, color: string}>  $series */
    public static function stackedBar(array $labels, array $series, bool $horizontal = false): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => array_values($labels),
                'datasets' => array_map(fn ($s) => [
                    'label' => $s['label'],
                    'data' => array_values($s['data']),
                    'backgroundColor' => $s['color'],
                    'borderRadius' => 3,
                    'borderSkipped' => false,
                    'maxBarThickness' => $horizontal ? 22 : 26,
                ], $series),
            ],
            'options' => [
                'indexAxis' => $horizontal ? 'y' : 'x',
                'maintainAspectRatio' => false,
                'interaction' => ['mode' => 'index', 'intersect' => false],
                'plugins' => ['legend' => ['position' => 'bottom', 'align' => 'start']],
                'scales' => [
                    'x' => ['stacked' => true, 'grid' => ['display' => $horizontal], 'beginAtZero' => true, 'ticks' => ['precision' => 0, 'maxRotation' => 0, 'autoSkipPadding' => 12]],
                    'y' => ['stacked' => true, 'grid' => ['display' => ! $horizontal], 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
                ],
            ],
        ];
    }

    public static function bar(array $labels, array $data, string $label, string $color): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => array_values($labels),
                'datasets' => [[
                    'label' => $label,
                    'data' => array_values($data),
                    'backgroundColor' => $color,
                    'hoverBackgroundColor' => $color,
                    'borderRadius' => 4,
                    'maxBarThickness' => 28,
                ]],
            ],
            'options' => [
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'x' => ['grid' => ['display' => false], 'ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 8]],
                    'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                ],
            ],
        ];
    }

    /** @param  array<int, array{label: string, value: int, color: string}>  $slices */
    public static function doughnut(array $slices): array
    {
        return [
            'type' => 'doughnut',
            'data' => [
                'labels' => array_column($slices, 'label'),
                'datasets' => [[
                    'data' => array_column($slices, 'value'),
                    'backgroundColor' => array_column($slices, 'color'),
                    'borderColor' => '#ffffff',
                    'borderWidth' => 3,
                    'hoverOffset' => 6,
                ]],
            ],
            'options' => [
                'maintainAspectRatio' => false,
                'cutout' => '72%',
                'plugins' => ['legend' => ['display' => false]],
            ],
        ];
    }

    /** A small trend line without axes, for stat tiles. */
    public static function sparkline(array $data, string $color): array
    {
        return [
            'type' => 'line',
            'data' => [
                'labels' => array_keys(array_values($data)),
                'datasets' => [[
                    'data' => array_values($data),
                    'borderColor' => $color,
                    'backgroundColor' => $color.'22',
                    'fill' => true,
                    'tension' => 0.35,
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                ]],
            ],
            'options' => [
                'maintainAspectRatio' => false,
                'animation' => false,
                'events' => [],
                'plugins' => ['legend' => ['display' => false], 'tooltip' => ['enabled' => false]],
                'scales' => ['x' => ['display' => false], 'y' => ['display' => false, 'beginAtZero' => true]],
                'layout' => ['padding' => 2],
            ],
        ];
    }
}
