<?php

namespace App\Http\Requests\Client;

use App\Enums\Priority;
use App\Http\Requests\Concerns\AcceptsAttachments;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    use AcceptsAttachments, ChecksReferences;

    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $clientId = $this->user()->client_id;

        // General categories, or those of the plan the client selected.
        $typeId = Service::query()
            ->where('client_id', $clientId)
            ->whereKey($this->integer('service_id'))
            ->value('service_type_id');

        return [
            'website_id' => $this->recordOf($clientId, 'websites'),
            'service_id' => $this->recordOf($clientId, 'services'),
            'ticket_category_id' => [
                'required',
                'integer',
                Rule::exists('ticket_categories', 'id')
                    ->where('is_active', true)
                    ->where(fn ($query) => $query->where(
                        fn ($query) => $query->whereNull('service_type_id')->orWhere('service_type_id', $typeId),
                    )),
            ],
            'priority' => ['required', Rule::enum(Priority::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            // Shown to the team as a link, so "javascript:" has to stop here.
            'url' => ['nullable', 'url:http,https', 'max:255'],
            ...$this->attachmentRules(),
        ];
    }
}
