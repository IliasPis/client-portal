<?php

namespace App\Http\Requests\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InvoiceRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice ? $this->user()->can('update', $invoice) : $this->user()->can('create', Invoice::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $invoice = $this->route('invoice');
        $clientId = $invoice->client_id ?? $this->integer('client_id');
        $amount = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'];

        return [
            // An invoice stays with the client it was issued to.
            'client_id' => $invoice ? ['exclude'] : ['required', ...$this->clientId()],
            'website_id' => $this->recordOf($clientId, 'websites'),
            'service_id' => $this->recordOf($clientId, 'services'),
            'invoice_number' => [
                'required', 'string', 'max:64',
                Rule::unique('invoices', 'invoice_number')->ignore($invoice),
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'subtotal' => $amount,
            'vat_amount' => $amount,
            'total' => $amount,
            'status' => ['required', Rule::enum(InvoiceStatus::class)],
            'pdf' => ['nullable', 'file', 'max:'.config('portal.uploads.document_size'), 'mimes:pdf'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['subtotal', 'vat_amount', 'total'])) {
                    return;
                }

                // Compared in cents, because 0.1 + 0.2 is not 0.3 for a float.
                $cents = fn (string $field): int => (int) round((float) $this->input($field) * 100);

                if ($cents('subtotal') + $cents('vat_amount') !== $cents('total')) {
                    $validator->errors()->add('total', __('validation.invoice_total'));
                }
            },
        ];
    }
}
