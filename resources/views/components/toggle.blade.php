@props(['name', 'label', 'hint' => null])
<label class="flex gap-3">
    <input type="checkbox" wire:model="{{ $name }}" class="mt-1 size-5 shrink-0 accent-rose">
    <span><span class="block font-bold">{{ $label }}</span>@if ($hint)<span class="text-sm text-ink-soft">{{ $hint }}</span>@endif</span>
</label>
