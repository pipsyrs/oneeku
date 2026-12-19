@props(['name', 'label', 'options'])
<div>
    <label for="{{ $name }}" class="font-bold">{{ $label }}</label>
    <select id="{{ $name }}" wire:model="{{ $name }}" {{ $attributes->class('field mt-1') }}>
        @foreach ($options as $option)
            <option value="{{ $option->value }}">{{ $option->label() }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
</div>
