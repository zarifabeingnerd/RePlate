<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    public const AUDIENCES = [
        'all' => 'Everyone', 'donor' => 'Donors', 'recipient' => 'Recipients', 'rider' => 'Riders',
    ];

    protected $fillable = ['author_id', 'title', 'body', 'audience'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
