<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamInvite extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'created_by',
        'token_hash',
        'max_uses',
        'uses_count',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isValid(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at->isPast()) {
            return false;
        }

        if ($this->uses_count >= $this->max_uses) {
            return false;
        }

        if ($this->team && $this->team->is_disbanded) {
            return false;
        }

        return true;
    }

    public function statusLabel(): string
    {
        if ($this->revoked_at !== null) {
            return 'Отозвано';
        }
        if ($this->expires_at->isPast()) {
            return 'Истекло';
        }
        if ($this->uses_count >= $this->max_uses) {
            return 'Исчерпано';
        }

        return 'Активно';
    }
}
