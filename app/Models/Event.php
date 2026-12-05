<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'area_id',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
        'cancellation_reason',
        'image_path',
        'thumb_path',
        'version',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

    public function waitlistedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) $this->confirmedRegistrations()->sum('team_size');
    }

    public function availableSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    public function thumbUrl(): string
    {
        if ($this->thumb_path) {
            return asset('storage/'.$this->thumb_path);
        }

        return asset($this->area?->placeholder_image ?? 'assets/images/event-park.jpg');
    }

    public function imageUrl(): string
    {
        if ($this->image_path) {
            return asset('storage/'.$this->image_path);
        }

        return asset($this->area?->placeholder_image ?? 'assets/images/event-park.jpg');
    }

    public function metaDescription(): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($this->description)));

        if (mb_strlen($plain, 'UTF-8') <= 160) {
            return $plain;
        }

        $cut = mb_substr($plain, 0, 159, 'UTF-8');
        $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > 80) {
            $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
        }

        return rtrim($cut, ' .,;:!?-').'…';
    }

    public function shortDescription(int $limit = 200): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', $this->description)), $limit, '…');
    }

    public function durationLabel(): string
    {
        $minutes = (int) $this->starts_at->diffInMinutes($this->ends_at);
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        if ($rem === 0) {
            return $hours.' ч';
        }

        return $hours.' ч '.$rem.' мин';
    }
}
