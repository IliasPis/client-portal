<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes the audit log. It is called at the few places that touch access or
 * money instead of through a global model observer, so the log stays short
 * enough for somebody to read.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $previous
     * @param  array<string, mixed>|null  $new
     */
    public function record(
        string $action,
        Model $entity,
        string $label,
        ?array $previous = null,
        ?array $new = null,
    ): void {
        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
            'entity_label' => $label,
            'previous_value' => $previous,
            'new_value' => $new,
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
        ]);
    }

    /**
     * Records which of the given fields the last save of the model changed.
     * Nothing is written when none of them did.
     *
     * @param  list<string>  $fields
     */
    public function recordChanges(string $action, Model $entity, string $label, array $fields): void
    {
        $changed = array_values(array_intersect($fields, array_keys($entity->getChanges())));

        if ($changed === []) {
            return;
        }

        $this->record(
            $action,
            $entity,
            $label,
            array_intersect_key($entity->getPrevious(), array_flip($changed)),
            array_intersect_key($entity->getAttributes(), array_flip($changed)),
        );
    }
}
