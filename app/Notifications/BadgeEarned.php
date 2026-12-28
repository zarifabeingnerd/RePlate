<?php

namespace App\Notifications;

use App\Models\Badge;

class BadgeEarned extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Badge $badge) {}

    public function title(): string
    {
        return 'Badge earned: '.$this->badge->name;
    }

    public function body(): string
    {
        return $this->badge->description;
    }

    public function url(): ?string
    {
        return route('profile.edit');
    }

    public function icon(): string
    {
        return 'award';
    }
}
