<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every admin change to prices, formulas and sources (who, when, before, after).
 * Changes made by the system itself (no logged-in user, e.g. source health updates) are not logged.
 */
trait Audited
{
    /** Columns the system updates on its own; changes to only these are not logged. */
    protected static array $auditIgnore = ['last_fetched_at', 'last_success_at', 'last_error', 'failures', 'updated_at'];

    public static function bootAudited(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'created', null, $m->getAttributes()));
        static::updated(function (Model $m) {
            $changed = array_diff_key($m->getChanges(), array_flip(static::$auditIgnore));
            if ($changed === []) {
                return;
            }
            static::writeAudit($m, 'updated', array_intersect_key($m->getOriginal(), $changed), $changed);
        });
        static::deleted(fn (Model $m) => static::writeAudit($m, 'deleted', $m->getOriginal(), null));
    }

    protected static function writeAudit(Model $m, string $action, ?array $before, ?array $after): void
    {
        if (! auth()->check()) {
            return;
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => class_basename($m),
            'subject_id' => $m->getKey(),
            'before' => $before,
            'after' => $after,
            'ip' => request()?->ip(),
        ]);
    }
}
