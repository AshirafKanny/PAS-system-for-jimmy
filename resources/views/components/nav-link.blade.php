@props(['route', 'active' => null, 'params' => []])
@php($isActive = request()->routeIs($active ?? $route))
<li class="nav-item">
    <a href="{{ route($route, $params) }}" @class(['nav-link', 'active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $slot }}</a>
</li>
