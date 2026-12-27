@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'icon' => null])
<div id="{{ $name }}_field">
    <label for="{{ $name }}" class="mb-1.5 block font-medium text-gray-900">{{ $label }}</label>

    <div class="flex items-center gap-2">
        @if ($icon)
            <span aria-hidden="true">{{ $icon }}</span>
        @endif

        @if ($type === 'textarea')
            <textarea id="{{ $name }}" name="{{ $name }}" rows="6" @error($name) aria-invalid="true" @enderror {{ $attributes->class('input') }}>{{ old($name, $value) }}</textarea>
        @else
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" @error($name) aria-invalid="true" @enderror {{ $attributes->class('input') }}>
        @endif

        {{ $slot }}
    </div>

    @if ($help)
        <p class="mt-1.5 text-gray-500">{{ $help }}</p>
    @endif
</div>
