@props(['icon' => 'inbox', 'title' => 'Nothing here yet'])
<div class="text-center py-4">
    <span class="icon-dot soft mb-2"><i class="bi bi-{{ $icon }}"></i></span>
    <div class="fw-semibold">{{ $title }}</div>
    @if ($slot->isNotEmpty())<div class="small text-muted mt-1">{{ $slot }}</div>@endif
</div>
