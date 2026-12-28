<?php

namespace App\Http\Requests\Admin;

use App\Enums\DocumentType;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        return $this->user()->can('create', Document::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $limits = config('portal.uploads');

        return [
            'client_id' => ['required', ...$this->clientId()],
            'website_id' => $this->recordOf($this->integer('client_id'), 'websites'),
            'type' => ['required', Rule::enum(DocumentType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'visible_to_client' => ['boolean'],
            'file' => [
                'required', 'file', 'max:'.$limits['document_size'], 'mimes:'.implode(',', $limits['document_types']),
            ],
        ];
    }
}
