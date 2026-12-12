{{-- A label, the input passed in the slot, and a place for the API's error about this field. --}}
@props(['name', 'label', 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>

    {{ $slot }}

    @if ($hint)
        <p class="mt-1 text-sm text-stone-500">{{ $hint }}</p>
    @endif

    <p id="{{ $name }}-error" data-error="{{ $name }}" class="mt-1 text-sm text-red-700"></p>
</div>
