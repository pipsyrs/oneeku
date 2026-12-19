@props(['name', 'label', 'hint' => null, 'type' => 'text', 'model' => true])
<div>
    <label for="{{ $name }}" class="font-bold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($model) wire:model="{{ $name }}" @elseif ($type !== 'password') value="{{ old($name) }}" @endif
           @error($name) aria-invalid="true" @enderror @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-note" @endif
           {{ $attributes->class('field mt-1') }}>
    @if ($errors->has($name))
        <p id="{{ $name }}-note" class="mt-1 font-bold text-rose">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $name }}-note" class="mt-1 text-sm text-ink-soft">{{ $hint }}</p>
    @endif
</div>
