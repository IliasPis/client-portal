<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Http\Requests\Concerns\ChecksReferences;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('ticket'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'assigned_to_user_id' => $this->activeStaffMember(),
        ];
    }
}
