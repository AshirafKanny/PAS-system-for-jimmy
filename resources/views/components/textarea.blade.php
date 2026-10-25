@props(['name', 'label', 'value' => null, 'help' => null, 'id' => null])
@php
    $id = $id ?? $name;
    $error = $errors->first($name);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->get('required'))<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $error])->merge(['rows' => 3]) }}
        @if ($help || $error) aria-describedby="{{ $id }}-desc" @endif
        @if ($error) aria-invalid="true" @endif
    >{{ old($name, $value) }}</textarea>
    @if ($error)
        <div class="invalid-feedback" id="{{ $id }}-desc">{{ $error }}</div>
    @elseif ($help)
        <div class="form-text" id="{{ $id }}-desc">{{ $help }}</div>
    @endif
</div>
