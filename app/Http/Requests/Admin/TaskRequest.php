<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task ? $this->user()->can('update', $task) : $this->user()->can('create', Task::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', ...$this->clientId()],
            'website_id' => $this->recordOf($this->integer('client_id'), 'websites'),
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'assigned_to_user_id' => $this->activeStaffMember(),
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'due_date' => ['nullable', 'date'],
            // A task without a client has nobody it could be visible to.
            'client_visible' => ['boolean', Rule::prohibitedIf(
                $this->boolean('client_visible') && ! $this->filled('client_id'),
            )],
        ];
    }
}
