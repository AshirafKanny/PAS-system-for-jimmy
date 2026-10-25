<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Closure extends Model
{
    use HasFactory;

    protected $fillable = ['service_id', 'starts_at', 'ends_at', 'reason'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Closures that apply to the service (or to every service) and overlap the period. */
    public function scopeAffecting(Builder $query, Service $service, $from, $to): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('service_id')->orWhere('service_id', $service->id))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from);
    }
}
