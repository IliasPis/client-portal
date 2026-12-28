<?php

namespace App\Enums;

enum ReminderStatus: string
{
    case Upcoming = 'upcoming';
    case Completed = 'completed';
    case Dismissed = 'dismissed';
}
