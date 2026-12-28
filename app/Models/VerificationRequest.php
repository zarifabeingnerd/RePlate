<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    use HasFactory;

    public const DOCUMENT_TYPES = [
        'nid' => 'National ID card',
        'trade_license' => 'Trade licence',
        'ngo_registration' => 'NGO Affairs Bureau / social welfare registration',
        'driving_license' => 'Driving licence',
        'student_id' => 'Student / volunteer ID',
        'other' => 'Other official document',
    ];

    protected $fillable = ['user_id', 'document_type', 'document_number', 'document_path'];

    protected function casts(): array
    {
        return [
            'status' => VerificationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
