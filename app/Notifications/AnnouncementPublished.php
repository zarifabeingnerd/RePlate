<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Support\Str;

class AnnouncementPublished extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Announcement $announcement) {}

    public function title(): string
    {
        return $this->announcement->title;
    }

    public function body(): string
    {
        return Str::limit($this->announcement->body, 200);
    }

    public function url(): ?string
    {
        return route('notifications.index');
    }

    public function icon(): string
    {
        return 'megaphone';
    }
}
