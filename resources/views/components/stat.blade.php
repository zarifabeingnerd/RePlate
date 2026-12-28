@props(['label', 'value', 'icon' => null, 'hint' => null, 'tone' => null])
<div class="card stat-card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div class="eyebrow">{{ $label }}</div>
        @if ($icon)<div class="stat-icon flex-shrink-0"><i class="bi bi-{{ $icon }}"></i></div>@endif
    </div>
    <div class="stat-value {{ $tone ? 'text-'.$tone : '' }}">{{ $value }}</div>
    @if ($hint)<div class="small text-muted mt-1">{{ $hint }}</div>@endif
</div></div>
