@props(['messages'])

@if ($messages)
    <p {{ $attributes->merge(['class' => 'label text-error']) }}>
        {{ collect((array) $messages)->join(' ') }}
    </p>
@endif
