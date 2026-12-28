<?php

use App\Models\AuditLog;
use App\Models\Client;
use App\Services\AuditLogger;

test('an entry can be neither changed nor deleted', function () {
    $client = Client::factory()->create();
    app(AuditLogger::class)->record('client.archived', $client, 'Olive Grove Foods');
    $entry = AuditLog::sole();

    expect(fn () => $entry->update(['entity_label' => 'Another name']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(AuditLog::sole()->entity_label)->toBe('Olive Grove Foods');
});
