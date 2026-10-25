@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null, 'id' => null])
@php
    $id = $id ?? $name;
    $error = $errors->first($name);
    $selected = (string) old($name, $value);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->get('required'))<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        {{ $attributes->class(['form-select', 'is-invalid' => $error]) }}
        @if ($help || $error) aria-describedby="{{ $id }}-desc" @endif
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($error)
        <div class="invalid-feedback" id="{{ $id }}-desc">{{ $error }}</div>
    @elseif ($help)
        <div class="form-text" id="{{ $id }}-desc">{{ $help }}</div>
    @endif
</div>
