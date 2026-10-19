@props(['value'])

<legend {{ $attributes->merge(['class' => 'fieldset-legend']) }}>
    {{ $value ?? $slot }}
</legend>
