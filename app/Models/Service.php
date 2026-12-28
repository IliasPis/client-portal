<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\ServiceStatus;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'client_id', 'website_id', 'service_type_id', 'name', 'provider', 'start_date', 'expiration_date',
    'billing_cycle', 'internal_cost', 'client_price', 'auto_renewal', 'status', 'notes_internal',
    'notes_client',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToClient, BelongsToWebsite, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'expiration_date' => 'date:Y-m-d',
            'billing_cycle' => BillingCycle::class,
            'internal_cost' => 'decimal:2',
            'client_price' => 'decimal:2',
            'auto_renewal' => 'boolean',
            'status' => ServiceStatus::class,
        ];
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /** @return HasOne<ServiceHostingDetail, $this> */
    public function hostingDetail(): HasOne
    {
        return $this->hasOne(ServiceHostingDetail::class);
    }

    /** @return HasOne<ServiceDomainDetail, $this> */
    public function domainDetail(): HasOne
    {
        return $this->hasOne(ServiceDomainDetail::class);
    }

    /** @return HasOne<ServiceMaintenanceDetail, $this> */
    public function maintenanceDetail(): HasOne
    {
        return $this->hasOne(ServiceMaintenanceDetail::class);
    }

    /** @return HasOne<ServiceLicenseDetail, $this> */
    public function licenseDetail(): HasOne
    {
        return $this->hasOne(ServiceLicenseDetail::class);
    }
}
