<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentStatusChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'from_status', 'to_status', 'from_starts_at', 'to_starts_at', 'changed_by', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => AppointmentStatus::class,
            'to_status' => AppointmentStatus::class,
            'from_starts_at' => 'immutable_datetime',
            'to_starts_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function isReschedule(): bool
    {
        return $this->from_starts_at !== null
            && $this->to_starts_at !== null
            && ! $this->from_starts_at->equalTo($this->to_starts_at);
    }
}
