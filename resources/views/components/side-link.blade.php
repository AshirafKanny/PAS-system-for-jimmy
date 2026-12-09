@props(['route', 'icon', 'active' => null, 'params' => [], 'badge' => null])
@php($isActive = request()->routeIs($active ?? $route))
<li>
    <a href="{{ route($route, $params) }}" @class(['nav-link', 'active' => $isActive]) @if ($isActive) aria-current="page" @endif>
        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
        <span>{{ $slot }}</span>
        @if ($badge)
            <span class="badge rounded-pill text-bg-warning">{{ $badge }}<span class="visually-hidden"> pending</span></span>
        @endif
    </a>
</li>
