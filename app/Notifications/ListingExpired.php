<?php

namespace App\Notifications;

use App\Models\FoodListing;

class ListingExpired extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public FoodListing $listing) {}

    public function title(): string
    {
        return 'Listing expired';
    }

    public function body(): string
    {
        return '"'.$this->listing->title.'" expired with '.$this->listing->quantity_remaining.' '.$this->listing->unit->value.' unclaimed.';
    }

    public function url(): ?string
    {
        return route('donor.listings.show', $this->listing);
    }

    public function icon(): string
    {
        return 'clock-history';
    }
}
