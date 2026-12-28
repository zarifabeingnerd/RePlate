<?php

namespace App\Notifications;

use App\Models\User;

class AccountStatusChanged extends ReplateNotification
{
    protected bool $sms = true;

    public function __construct(public User $user) {}

    public function title(): string
    {
        return 'Account '.$this->user->status->label();
    }

    public function body(): string
    {
        return match ($this->user->status->value) {
            'active' => 'Your account is verified and active. Welcome to RePlate!', 'suspended' => 'Your account was suspended: '.($this->user->status_reason ?? 'contact support.'), 'rejected' => 'Your verification was rejected: '.($this->user->status_reason ?? 'please resubmit documents.'), default => 'Your account is pending verification.'
        };
    }

    public function url(): ?string
    {
        return route('dashboard');
    }

    public function icon(): string
    {
        return 'shield-check';
    }
}
