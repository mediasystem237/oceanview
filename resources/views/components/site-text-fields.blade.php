@props(['field', 'label', 'settings'])

{{-- French and English versions of one public text (see App\Support\SiteText) --}}
@php $texts = \App\Support\SiteText::resolve($field, $settings->texts ?? []); @endphp

<div class="grid 2xl:grid-cols-2 gap-x-6 gap-y-2">
    @foreach(['fr' => $label, 'en' => $label.' (anglais)'] as $lang => $title)
        <fieldset class="fieldset min-w-0">
            <x-input-label for="texts-{{ $field }}-{{ $lang }}" :value="$title" />
            @if(in_array($field, \App\Support\SiteText::RICH, true))
                <x-rich-text-editor name="texts[{{ $field }}][{{ $lang }}]" :value="old('texts.'.$field.'.'.$lang, $texts[$lang])" />
            @else
                <x-text-input id="texts-{{ $field }}-{{ $lang }}" name="texts[{{ $field }}][{{ $lang }}]" type="text" :value="old('texts.'.$field.'.'.$lang, $texts[$lang])" />
            @endif
            <x-input-error :messages="$errors->get('texts.'.$field.'.'.$lang)" />
        </fieldset>
    @endforeach
</div>
