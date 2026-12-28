<?php

namespace App\Notifications;

use App\Models\DeliveryTask;

class NewDeliveryTask extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public DeliveryTask $task) {}

    public function title(): string
    {
        return 'New delivery task nearby';
    }

    public function body(): string
    {
        return 'Pickup from '.$this->task->allocation->listing->donor->displayName().' → '.$this->task->allocation->recipient->displayName().($this->task->distance_km ? ' ('.$this->task->distance_km.' km)' : '').'.';
    }

    public function url(): ?string
    {
        return route('rider.tasks.show', $this->task);
    }

    public function icon(): string
    {
        return 'bicycle';
    }
}
