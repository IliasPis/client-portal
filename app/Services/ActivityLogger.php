<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Feeds the timeline of a client. Only events that mean something to a
 * reader are recorded, not every edit of a field.
 */
class ActivityLogger
{
    /** @param  array<string, mixed>  $params */
    public function record(
        int $clientId,
        string $event,
        array $params = [],
        ?Model $entity = null,
        ?int $websiteId = null,
        bool $clientVisible = true,
    ): void {
        ActivityLog::create([
            'client_id' => $clientId,
            'website_id' => $websiteId,
            'actor_user_id' => Auth::id(),
            'action' => $event,
            'params' => $params,
            'client_visible' => $clientVisible,
            'entity_type' => $entity?->getMorphClass(),
            'entity_id' => $entity?->getKey(),
        ]);
    }
}
