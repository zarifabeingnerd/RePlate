<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Support\Str;

class NewMessage extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public Message $message) {}

    public function title(): string
    {
        return 'New message from '.$this->message->sender->displayName();
    }

    public function body(): string
    {
        return Str::limit($this->message->body, 120);
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->message->allocation_id).'#messages';
    }

    public function icon(): string
    {
        return 'chat-dots';
    }
}
