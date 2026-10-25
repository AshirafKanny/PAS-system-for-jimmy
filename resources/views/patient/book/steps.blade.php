@php($labels = ['Choose a service', 'Choose a date and time', 'Review and send'])
<ol class="steps" aria-label="Booking progress">
    @foreach ($labels as $i => $label)
        <li @class(['done' => $i + 1 < $current, 'current' => $i + 1 === $current]) @if ($i + 1 === $current) aria-current="step" @endif>{{ $label }}</li>
    @endforeach
</ol>
