<?php

namespace App\Notifications;

use App\Models\Allocation;

class ListingAllocated extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public Allocation $allocation) {}

    public function title(): string
    {
        return 'Your donation was allocated';
    }

    public function body(): string
    {
        return $this->allocation->quantity.' '.$this->allocation->listing->unit->value.' of "'.$this->allocation->listing->title.'" go to '.$this->allocation->recipient->displayName().'.';
    }

    public function url(): ?string
    {
        return route('donor.listings.show', $this->allocation->food_listing_id);
    }

    public function icon(): string
    {
        return 'check2-circle';
    }
}
