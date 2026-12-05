<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'preferred_area_id',
        'preferred_times',
        'comment',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'created_user_id',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => ParticipationFormat::class,
            'preferred_times' => 'array',
            'status' => VolunteerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function preferredArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'preferred_area_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }

    public function formattedPhone(): string
    {
        return PhoneHelper::format($this->phone);
    }
}
