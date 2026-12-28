<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Reminder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReminderRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        return $this->user()->can('create', Reminder::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $clientId = $this->integer('client_id');

        return [
            'client_id' => ['nullable', ...$this->clientId()],
            'website_id' => $this->recordOf($clientId, 'websites'),
            'service_id' => $this->recordOf($clientId, 'services'),
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'remind_at' => ['required', 'date'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'assigned_to_user_id' => $this->activeStaffMember(),
        ];
    }
}
