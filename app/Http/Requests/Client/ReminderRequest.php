<?php

namespace App\Http\Requests\Client;

use App\Models\Reminder;
use Illuminate\Foundation\Http\FormRequest;

class ReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Reminder::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'remind_at' => ['required', 'date', 'after_or_equal:today'],
        ];
    }
}
