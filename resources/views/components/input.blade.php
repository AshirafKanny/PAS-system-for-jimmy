@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'bag' => 'default', 'id' => null])
@php
    $id = $id ?? str_replace(['[', ']'], ['-', ''], $name);
    $error = $errors->getBag($bag)->first($name);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->get('required'))<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $error]) }}
        @if ($help || $error) aria-describedby="{{ $id }}-desc" @endif
        @if ($error) aria-invalid="true" @endif
    >
    @if ($error)
        <div class="invalid-feedback" id="{{ $id }}-desc">{{ $error }}</div>
    @elseif ($help)
        <div class="form-text" id="{{ $id }}-desc">{{ $help }}</div>
    @endif
</div>
