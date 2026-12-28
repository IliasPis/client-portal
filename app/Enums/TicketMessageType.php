<?php

namespace App\Enums;

enum TicketMessageType: string
{
    case ClientMessage = 'client_message';
    case StaffReply = 'staff_reply';
    /** Written by staff for staff. Never sent to a client. */
    case InternalNote = 'internal_note';
}
