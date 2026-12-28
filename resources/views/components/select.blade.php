@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])
@php($dot = str_replace(['[', ']'], ['.', ''], $name))
@php($selected = (string) old($dot, $value instanceof \BackedEnum ? $value->value : $value))
<div class="mb-3">
    @if ($label)<label class="form-label" for="f-{{ $dot }}">{{ $label }}</label>@endif
    <select id="f-{{ $dot }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-select'.($errors->has($dot) ? ' is-invalid' : '')]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected($selected === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @error($dot)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
