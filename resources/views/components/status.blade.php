@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $label = method_exists($status, 'label') ? $status->label() : ucfirst(str_replace('_', ' ', $value));
    $colour = match ($value) {
        'available', 'active', 'approved', 'completed', 'delivered', 'allocated', 'resolved' => 'pill-ok',
        'partially_allocated', 'awaiting_pickup', 'accepted', 'rider_assigned', 'investigating' => 'pill-info',
        'pending', 'awaiting_rider', 'open', 'in_transit', 'picked_up' => 'pill-wait',
        'expired', 'cancelled', 'dismissed' => 'pill-off',
        'rejected', 'failed', 'suspended', 'disputed' => 'pill-bad',
        default => 'pill-off',
    };
@endphp
<span {{ $attributes->merge(['class' => "badge {$colour}"]) }}>{{ $label }}</span>
