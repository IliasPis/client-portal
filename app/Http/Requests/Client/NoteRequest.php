<?php

namespace App\Http\Requests\Client;

use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'website_id' => $this->recordOf($this->user()->client_id, 'websites'),
            'body' => ['required', 'string', 'max:10000'],
        ];
    }
}
