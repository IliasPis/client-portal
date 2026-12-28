<?php

namespace App\Enums;

enum WebsiteStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Maintenance = 'maintenance';
}
