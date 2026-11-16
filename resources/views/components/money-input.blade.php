@props(['name', 'value' => '', 'scale' => 2, 'required' => false])
@php($moneyValue = is_scalar($value) ? (string) $value : '')
<span class="block" x-data="moneyInput(@js($moneyValue), {{ (int) $scale }})" x-init="$nextTick(() => enable())">
    <input type="text" name="{{ $name }}" value="{{ $moneyValue }}" x-ref="visible" class="ui-input @error($name) ui-input--error @enderror" inputmode="decimal" autocomplete="off" :value="display" @input="onInput($event)" @beforeinput="beforeInput($event)" @paste="onPaste($event)" @compositionstart="composing = true" @compositionend="composing = false; onInput($event)" @if($required) required @endif {{ $attributes }}>
    <input type="hidden" name="{{ $name }}" value="{{ $moneyValue }}" x-ref="hidden" :value="raw" disabled>
</span>
