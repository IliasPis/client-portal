<?php

namespace App\Enums;

/** Which side a reminder belongs to. Staff reminders never reach the client. */
enum ReminderOwner: string
{
    case Staff = 'staff';
    case Client = 'client';
}
