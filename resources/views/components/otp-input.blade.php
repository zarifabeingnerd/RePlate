{{-- One-time code entry. A single real input (paste/autofill friendly) drawn as boxes. --}}
@props(['name' => 'code', 'label' => 'One-time code'])
@php($len = (int) config('replate.otp.length', 6))
<div class="mb-3">
    <div class="otp" data-otp>
        <div class="otp-boxes" aria-hidden="true">@for ($i = 0; $i < $len; $i++)<span></span>@endfor</div>
        <input name="{{ $name }}" aria-label="{{ $label }}" inputmode="numeric" autocomplete="one-time-code" pattern="{{ '[0-9]{'.$len.'}' }}" maxlength="{{ $len }}" required>
    </div>
    @error($name)<div class="text-danger small mt-2">{{ $message }}</div>@enderror
</div>
