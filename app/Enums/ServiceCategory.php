<?php

namespace App\Enums;

/**
 * What kind of service a service type describes. It decides which detail
 * table a service uses, see App\Services\ServiceDetailSynchronizer.
 */
enum ServiceCategory: string
{
    case Hosting = 'hosting';
    case Domain = 'domain';
    case Maintenance = 'maintenance';
    case License = 'license';
    case Other = 'other';
}
