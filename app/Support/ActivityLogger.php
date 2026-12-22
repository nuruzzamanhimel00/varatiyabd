<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only audit trail writer. Action names are dotted, e.g. `user.approved`.
 */
final class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(?User $actor, string $action, ?Model $subject = null, array $properties = []): ActivityLog
    {
        $log = new ActivityLog;
        $log->fill([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()->ip(),
            'user_agent' => str((string) request()->userAgent())->limit(250, '')->toString() ?: null,
        ]);

        if ($subject !== null) {
            $log->subject()->associate($subject);
        }

        $log->save();

        return $log;
    }
}
