<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * Record an event. Callers pass only identifiers and non-sensitive context:
     * never passwords, tokens, or patient notes.
     */
    public function log(string $event, ?Model $subject = null, array $properties = [], ?User $actor = null): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'user_id' => ($actor ?? Auth::user())?->getKey(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit($request->userAgent(), 250, '') : null,
        ]);
    }
}
