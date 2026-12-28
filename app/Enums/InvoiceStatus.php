<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Unpaid = 'unpaid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    /**
     * Statuses that still have to be paid.
     *
     * @return list<self>
     */
    public static function outstanding(): array
    {
        return [self::Sent, self::Unpaid, self::Overdue];
    }
}
