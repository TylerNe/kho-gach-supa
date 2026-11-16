@props(['name', 'label', 'type' => 'text'])

<div class="ui-field">
    <label class="ui-label" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        {{ $attributes->class(['ui-input', 'ui-input--error' => $errors->has($name)]) }}
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @error($name)<p class="ui-field-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>
