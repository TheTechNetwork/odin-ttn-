{{-- "shows" lists the fields that only matter while the switch is on. --}}
@props(['name', 'label', 'checked' => false, 'shows' => []])
<label class="flex cursor-pointer items-center gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" role="switch" name="{{ $name }}" value="1" class="switch" data-shows="{{ implode(' ', $shows) }}" @checked(old($name, $checked))>
    <span>{{ $label }}</span>
</label>
