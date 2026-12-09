@props(['icon' => 'inbox', 'title'])
<div class="empty-state">
    <span class="empty-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
    <p class="fw-semibold text-body mb-1">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="small">{{ $slot }}</div>
    @endif
</div>
