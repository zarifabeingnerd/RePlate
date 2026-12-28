<?php

namespace App\Notifications;

use App\Models\Allocation;

class ClaimAllocated extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public Allocation $allocation) {}

    public function title(): string
    {
        return 'Food allocated to you';
    }

    public function body(): string
    {
        return 'You received '.$this->allocation->quantity.' '.$this->allocation->listing->unit->value.' of "'.$this->allocation->listing->title.'". '.($this->allocation->isDelivery() ? 'A rider will deliver it.' : 'Collect before '.$this->allocation->pickup_deadline->format('M j, g:i A').'.');
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->allocation);
    }

    public function icon(): string
    {
        return 'bag-check';
    }
}
