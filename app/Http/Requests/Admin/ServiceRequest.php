<?php

namespace App\Http\Requests\Admin;

use App\Enums\BillingCycle;
use App\Enums\Permission;
use App\Enums\ServiceStatus;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        $service = $this->route('service');

        return $service ? $this->user()->can('update', $service) : $this->user()->can('create', Service::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = $this->route('service');

        return [
            // A service stays with the client it was sold to.
            'client_id' => $service ? ['exclude'] : ['required', ...$this->clientId()],
            'website_id' => $this->recordOf($service->client_id ?? $this->integer('client_id'), 'websites'),
            'service_type_id' => ['required', 'integer', Rule::exists('service_types', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            // Left out for people who may not see it, so that saving the
            // form cannot empty a value they were never shown.
            'internal_cost' => [
                Rule::excludeIf($this->user()->cannot(Permission::ViewServiceCosts)),
                'nullable', 'numeric', 'min:0', 'max:99999999',
            ],
            'client_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'auto_renewal' => ['boolean'],
            'status' => ['required', Rule::enum(ServiceStatus::class)],
            'notes_internal' => ['nullable', 'string', 'max:10000'],
            'notes_client' => ['nullable', 'string', 'max:10000'],

            // Only the fields that fit the category of the service type are
            // stored, see ServiceDetailSynchronizer.
            'hosting_package' => ['nullable', 'string', 'max:255'],
            'hosting_server' => ['nullable', 'string', 'max:255'],
            'hosting_ip' => ['nullable', 'ip'],
            'hosting_storage' => ['nullable', 'string', 'max:64'],
            'domain_registrar' => ['nullable', 'string', 'max:255'],
            'domain_nameservers' => ['nullable', 'string', 'max:1000'],
            'domain_dns_provider' => ['nullable', 'string', 'max:255'],
            'maintenance_plan' => ['nullable', 'string', 'max:255'],
            'maintenance_included_hours' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'maintenance_used_hours' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'maintenance_sla' => ['nullable', 'string', 'max:255'],
            'license_type' => ['nullable', 'string', 'max:255'],
            'license_purchased_by' => ['nullable', 'in:us,client'],
            'license_status' => ['nullable', 'string', 'max:64'],
        ];
    }
}
