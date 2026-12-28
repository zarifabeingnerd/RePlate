<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Notification;

/**
 * Base class for all in-app notifications. Each notification is stored in
 * the database (shown in the bell / notifications page) and, when the user
 * opted in and the event is important enough, also sent by SMS.
 */
abstract class ReplateNotification extends Notification
{
    /** Whether this event is important enough to be sent by SMS. */
    protected bool $sms = false;

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): ?string;

    public function icon(): string
    {
        return 'bell';
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($this->sms && ($notifiable->notify_sms ?? false) && ($notifiable->phone ?? null)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => $this->url(),
            'icon' => $this->icon(),
        ];
    }

    public function toSms(object $notifiable): string
    {
        return 'RePlate: '.$this->title().' - '.$this->body();
    }
}
