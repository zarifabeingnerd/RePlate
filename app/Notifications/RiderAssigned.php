<?php

namespace App\Notifications;

use App\Models\DeliveryTask;

class RiderAssigned extends ReplateNotification
{
    protected bool $sms = false;

    public function __construct(public DeliveryTask $task) {}

    public function title(): string
    {
        return 'Rider assigned';
    }

    public function body(): string
    {
        return $this->task->rider->name.' will handle "'.$this->task->allocation->listing->title.'".';
    }

    public function url(): ?string
    {
        return route('allocations.show', $this->task->allocation_id);
    }

    public function icon(): string
    {
        return 'person-check';
    }
}
