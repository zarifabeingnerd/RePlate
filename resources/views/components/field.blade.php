{{-- Bootstrap form field with label and validation message. --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null])
@php($dot = str_replace(['[', ']'], ['.', ''], $name))
<div class="mb-3">
    @if ($label)<label class="form-label" for="f-{{ $dot }}">{{ $label }}</label>@endif
    @if ($type === 'textarea')
        <textarea id="f-{{ $dot }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($dot) ? ' is-invalid' : ''), 'rows' => 3]) }}>{{ old($dot, $value) }}</textarea>
    @else
        <input id="f-{{ $dot }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($dot, $value) }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($dot) ? ' is-invalid' : '')]) }}>
    @endif
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
    @error($dot)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
