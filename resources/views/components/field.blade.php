@props(['name', 'icon' => 'user', 'type' => 'text', 'value' => null])
<div class="field"><x-icon :name="$icon" /><input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" {{ $attributes->class(['is-err' => $errors->has($name)]) }}>@if ($type === 'password')<button type="button" class="eye" aria-label="إظهار كلمة السر" data-eye="{{ $name }}"><x-icon name="eye" /></button>@endif</div>
@error($name)<span class="ferr">{{ $message }}</span>@enderror
