<?php

namespace App\Http\Requests\Admin;

use App\Enums\ClientStatus;
use App\Enums\Priority;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client ? $this->user()->can('update', $client) : $this->user()->can('create', Client::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'vat_number' => [
                'nullable', 'string', 'max:32',
                Rule::unique('clients', 'vat_number')->ignore($this->route('client')),
            ],
            'tax_office' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:1000'],
            'billing_email' => ['nullable', 'email', 'max:255'],
            'technical_email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::enum(ClientStatus::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'start_date' => ['nullable', 'date'],
            'next_action' => ['nullable', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string', 'max:10000'],
            'client_visible_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
