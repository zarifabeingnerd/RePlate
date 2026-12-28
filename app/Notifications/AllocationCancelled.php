<?php

namespace App\Notifications;

use App\Models\Allocation;

class AllocationCancelled extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public Allocation $allocation) {}

    public function title(): string
    {
        return 'Allocation '.($this->allocation->status->value === 'failed' ? 'failed' : 'cancelled');
    }

    public function body(): string
    {
        return '"'.$this->allocation->listing->title.'": '.($this->allocation->cancel_reason ?? 'cancelled').'.';
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->allocation);
    }

    public function icon(): string
    {
        return 'exclamation-triangle';
    }
}
