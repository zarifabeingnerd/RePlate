<?php

namespace App\Notifications;

use App\Models\Allocation;

class PickupConfirmed extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Allocation $allocation) {}

    public function title(): string
    {
        return 'Food picked up';
    }

    public function body(): string
    {
        return '"'.$this->allocation->listing->title.'" has been collected'.($this->allocation->isDelivery() ? ' by the rider and is on its way.' : '.');
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->allocation);
    }

    public function icon(): string
    {
        return 'box-seam';
    }
}
