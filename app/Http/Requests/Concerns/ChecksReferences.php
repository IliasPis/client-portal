<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * An id that exists is not enough. A website, a service or a request has to
 * belong to the client the record is for, otherwise the name of one client's
 * website could end up on a page of another client.
 */
trait ChecksReferences
{
    /** @return list<string|Exists> */
    protected function clientId(): array
    {
        return ['integer', Rule::exists('clients', 'id')->withoutTrashed()];
    }

    /**
     * The id of a record that belongs to the given client.
     *
     * @return list<string|Exists>
     */
    protected function recordOf(int $clientId, string $table): array
    {
        return ['nullable', 'integer', Rule::exists($table, 'id')->where('client_id', $clientId)];
    }

    /** @return list<string|Exists> */
    protected function activeStaffMember(): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists('users', 'id')->whereNull('client_id')->where('is_active', true),
        ];
    }
}
