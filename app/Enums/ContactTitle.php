<?php

namespace App\Enums;

enum ContactTitle: string
{
    case Owner = 'owner';
    case Accountant = 'accountant';
    case Marketing = 'marketing';
    case Employee = 'employee';
    case Other = 'other';
}
