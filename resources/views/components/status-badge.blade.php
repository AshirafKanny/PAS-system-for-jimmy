@props(['status'])
<span {{ $attributes->merge(['class' => 'status-badge '.$status->badgeClass()]) }}>{{ $status->label() }}</span>
