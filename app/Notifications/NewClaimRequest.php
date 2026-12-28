<?php

namespace App\Notifications;

use App\Models\Claim;

class NewClaimRequest extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Claim $claim) {}

    public function title(): string
    {
        return 'New claim request';
    }

    public function body(): string
    {
        return $this->claim->recipient->displayName().' requested '.$this->claim->quantity_requested.' '.$this->claim->listing->unit->value.' of "'.$this->claim->listing->title.'".';
    }

    public function url(): ?string
    {
        return route('donor.listings.show', $this->claim->food_listing_id);
    }

    public function icon(): string
    {
        return 'inbox';
    }
}
