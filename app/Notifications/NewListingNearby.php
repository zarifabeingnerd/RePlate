<?php

namespace App\Notifications;

use App\Models\FoodListing;

class NewListingNearby extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public FoodListing $listing, public float $distanceKm) {}

    public function title(): string
    {
        return 'Food available nearby';
    }

    public function body(): string
    {
        return $this->listing->title.' ('.$this->listing->quantity_remaining.' '.$this->listing->unit->value.') is '.$this->distanceKm.' km away. Expires '.$this->listing->expires_at->diffForHumans().'.';
    }

    public function url(): ?string
    {
        return route('recipient.listings.show', $this->listing);
    }

    public function icon(): string
    {
        return 'geo-alt';
    }
}
