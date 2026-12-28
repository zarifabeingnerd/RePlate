@props(['lat' => null, 'lng' => null, 'address' => null, 'addressName' => 'address', 'addressLabel' => 'Address'])
@php($id = 'picker'.uniqid())
<div class="mb-3">
    <label class="form-label" for="{{ $id }}-address">{{ $addressLabel }}</label>
    <input id="{{ $id }}-address" name="{{ $addressName }}" class="form-control @error($addressName) is-invalid @enderror" value="{{ old($addressName, $address) }}" required maxlength="255">
    @error($addressName)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="form-label mb-0">Pin location <span class="text-muted small">(click the map or drag the pin)</span></span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="{{ $id }}-locate"><i class="bi bi-crosshair"></i> Use my location</button>
    </div>
    <div class="map map-sm border" data-picker data-lat="#{{ $id }}-lat" data-lng="#{{ $id }}-lng" data-locate="#{{ $id }}-locate"
         data-default-lat="{{ config('replate.map.default_lat') }}" data-default-lng="{{ config('replate.map.default_lng') }}"></div>
    <input type="hidden" name="latitude" id="{{ $id }}-lat" value="{{ old('latitude', $lat) }}">
    <input type="hidden" name="longitude" id="{{ $id }}-lng" value="{{ old('longitude', $lng) }}">
    @error('latitude')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
