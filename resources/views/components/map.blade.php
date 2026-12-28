@props(['markers' => [], 'center' => null, 'route' => false, 'zoom' => 13, 'class' => 'map'])
@php
    $mapConfig = [
        'center' => $center ?? [config('replate.map.default_lat'), config('replate.map.default_lng')],
        'markers' => $markers, 'route' => $route, 'zoom' => $zoom,
    ];
@endphp
<div {{ $attributes->merge(['class' => $class]) }} data-map="{{ json_encode($mapConfig) }}"></div>
