<?php

namespace App\Http\Requests\Admin;

use App\Enums\MaintenanceCheck;
use App\Models\MaintenanceLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MaintenanceLog::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'website_id' => ['required', 'integer', Rule::exists('websites', 'id')->withoutTrashed()],
            'performed_at' => ['required', 'date', 'before_or_equal:today'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'notes_internal' => ['nullable', 'string', 'max:10000'],
            'notes_client' => ['nullable', 'string', 'max:10000'],
            'client_visible' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['distinct', Rule::enum(MaintenanceCheck::class)],
        ];
    }
}
