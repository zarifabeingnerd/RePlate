<?php

namespace App\Notifications;

use App\Models\FoodListing;

class ListingCancelled extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public FoodListing $listing) {}

    public function title(): string
    {
        return 'Listing cancelled';
    }

    public function body(): string
    {
        return '"'.$this->listing->title.'" was cancelled and is no longer available.';
    }

    public function url(): ?string
    {
        return null;
    }

    public function icon(): string
    {
        return 'slash-circle';
    }
}
