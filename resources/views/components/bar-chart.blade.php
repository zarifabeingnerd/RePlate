{{-- Dependency-free bar chart. $labels and $values are equal-length arrays. --}}
@props(['labels' => [], 'values' => [], 'suffix' => ''])
@php($max = max(array_merge([1], $values)))
@if (array_sum($values) == 0)
    <x-empty icon="bar-chart" title="No completed donations in this period yet" />
@else
    <div class="bar-chart" role="img" aria-label="Bar chart">
        @foreach ($values as $i => $v)
            <div class="bar" style="height: {{ max(2, round($v / $max * 100)) }}%" data-bs-toggle="tooltip" title="{{ $labels[$i] ?? '' }}: {{ number_format($v) }}{{ $suffix }}"></div>
        @endforeach
    </div>
    <div class="bar-labels mt-1">@foreach ($labels as $l)<span>{{ \Illuminate\Support\Str::before($l, ' ') }}</span>@endforeach</div>
@endif
