<?php

namespace App\Enums;

enum TicketStatus: string
{
    case New = 'new';
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingClient = 'waiting_client';
    case WaitingThirdParty = 'waiting_third_party';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public static function open(): array
    {
        return [...self::inHand(), ...self::waiting()];
    }

    /**
     * Open and on the desk of the team.
     *
     * @return list<self>
     */
    public static function inHand(): array
    {
        return [self::New, self::Open, self::InProgress, self::Scheduled];
    }

    /** @return list<self> */
    public static function waiting(): array
    {
        return [self::WaitingClient, self::WaitingThirdParty];
    }
}
