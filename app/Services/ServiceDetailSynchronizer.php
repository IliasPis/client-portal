<?php

namespace App\Services;

use App\Enums\ServiceCategory;
use App\Models\Service;

/**
 * A service has one row in the detail table of its category: hosting,
 * domain, maintenance or license. The category comes from the service type
 * and is never chosen in the form, and the mapping lives only here.
 */
class ServiceDetailSynchronizer
{
    /** @param  array<string, mixed>  $data */
    public function sync(Service $service, array $data): void
    {
        $category = $service->serviceType()->firstOrFail()->category;

        $details = [
            ServiceCategory::Hosting->value => [$service->hostingDetail(), [
                'package' => $data['hosting_package'] ?? null,
                'server' => $data['hosting_server'] ?? null,
                'ip' => $data['hosting_ip'] ?? null,
                'storage' => $data['hosting_storage'] ?? null,
            ]],
            ServiceCategory::Domain->value => [$service->domainDetail(), [
                'registrar' => $data['domain_registrar'] ?? null,
                'nameservers' => $data['domain_nameservers'] ?? null,
                'dns_provider' => $data['domain_dns_provider'] ?? null,
            ]],
            ServiceCategory::Maintenance->value => [$service->maintenanceDetail(), [
                'plan' => $data['maintenance_plan'] ?? null,
                'included_hours' => $data['maintenance_included_hours'] ?? 0,
                'used_hours' => $data['maintenance_used_hours'] ?? 0,
                'sla' => $data['maintenance_sla'] ?? null,
            ]],
            ServiceCategory::License->value => [$service->licenseDetail(), [
                'license_type' => $data['license_type'] ?? null,
                'purchased_by' => $data['license_purchased_by'] ?? 'us',
                'license_status' => $data['license_status'] ?? 'active',
            ]],
        ];

        foreach ($details as $owner => [$relation, $values]) {
            // The type of a service can change, so the row of the previous
            // category must not stay behind.
            $owner === $category->value ? $relation->updateOrCreate([], $values) : $relation->delete();
        }
    }
}
