<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use HasFactory;

    // Status, seat and reference are only ever set by the booking and lifecycle services.
    protected $fillable = ['patient_note'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
            'seat_number' => 'integer',
        ];
    }

    /** Random, non-sequential reference without easily confused characters (0/O, 1/I). */
    public static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $reference = 'APT-';
            for ($i = 0; $i < 6; $i++) {
                $reference .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(AppointmentStatusChange::class)->latest('created_at')->latest('id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', AppointmentStatus::activeValues());
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->active()->where('starts_at', '>=', now())->orderBy('starts_at');
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->lte(now());
    }
}
