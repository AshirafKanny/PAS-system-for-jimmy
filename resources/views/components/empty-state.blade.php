@props(['icon' => 'inbox', 'title'])
<div class="empty-state">
    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    <p class="fw-semibold text-body mb-1">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
