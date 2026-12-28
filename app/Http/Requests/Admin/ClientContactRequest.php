<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContactRight;
use App\Enums\ContactTitle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client') ?? $this->route('contact')->client;

        return $this->user()->can('update', $client);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->route('contact')?->user_id),
            ],
            'contact_title' => ['required', Rule::enum(ContactTitle::class)],
            'is_primary' => ['boolean'],
            'locale' => ['required', Rule::in(config('portal.locales'))],
            ...array_fill_keys(ContactRight::columns(), ['boolean']),
        ];
    }

    /**
     * The contact record. A right that is not in the request is not granted.
     *
     * @return array<string, mixed>
     */
    public function contact(): array
    {
        return [
            'contact_title' => $this->validated('contact_title'),
            'is_primary' => $this->boolean('is_primary'),
            ...array_map($this->boolean(...), array_combine(ContactRight::columns(), ContactRight::columns())),
        ];
    }

    /** @return array{name: string, email: string, locale: string} */
    public function account(): array
    {
        return $this->safe()->only(['name', 'email', 'locale']);
    }
}
