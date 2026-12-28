<?php

namespace App\Notifications;

use App\Models\Claim;

class ClaimNotAllocated extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Claim $claim, public string $reason) {}

    public function title(): string
    {
        return 'Claim not allocated';
    }

    public function body(): string
    {
        return '"'.$this->claim->listing->title.'": '.$this->reason;
    }

    public function url(): ?string
    {
        return route('recipient.claims.index');
    }

    public function icon(): string
    {
        return 'x-circle';
    }
}
