<?php

namespace App\Http\Requests\Admin;

use App\Enums\NoteVisibility;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NoteRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        return $this->user()->can('create', Note::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $clientId = $this->integer('client_id');

        return [
            'client_id' => ['required', ...$this->clientId()],
            'website_id' => $this->recordOf($clientId, 'websites'),
            'service_id' => $this->recordOf($clientId, 'services'),
            'ticket_id' => $this->recordOf($clientId, 'tickets'),
            'visibility' => ['required', Rule::enum(NoteVisibility::class)],
            'body' => ['required', 'string', 'max:10000'],
        ];
    }
}
