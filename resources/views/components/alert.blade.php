@props(['variant' => 'error'])

<div {{ $attributes->class(['ui-alert', 'ui-alert--'.$variant]) }} role="{{ $variant === 'error' ? 'alert' : 'status' }}">{{ $slot }}</div>
