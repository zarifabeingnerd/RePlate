<?php

namespace App\Notifications;

use App\Models\Allocation;

class DonationCompleted extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Allocation $allocation) {}

    public function title(): string
    {
        return 'Donation completed';
    }

    public function body(): string
    {
        return '"'.$this->allocation->listing->title.'" reached '.$this->allocation->recipient->displayName().'. '.$this->allocation->meals_saved.' meals saved. Please rate this exchange.';
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->allocation);
    }

    public function icon(): string
    {
        return 'heart';
    }
}
