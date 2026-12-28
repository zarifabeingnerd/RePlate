<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Allocation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessage;

/**
 * In-app messaging between the donor, recipient and rider of a donation.
 */
class MessagingService
{
    public function send(Allocation $allocation, User $sender, string $body): Message
    {
        $allocation->loadMissing('listing', 'deliveryTask');
        if (! $allocation->isParticipant($sender)) {
            throw new DomainRuleException('You are not part of this donation.');
        }

        $message = $allocation->messages()->create(['sender_id' => $sender->id, 'body' => trim($body)]);
        $message->setRelation('sender', $sender);

        foreach ($allocation->participantIds() as $userId) {
            if ($userId !== $sender->id) {
                User::find($userId)?->notify(new NewMessage($message));
            }
        }

        return $message;
    }
}
