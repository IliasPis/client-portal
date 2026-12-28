<?php

namespace App\Http\Controllers;

use App\Actions\AddTicketMessage;
use App\Http\Requests\TicketMessageRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;

class TicketMessageController extends Controller
{
    /** Used by both sides. Who is writing decides what kind of message it is. */
    public function __invoke(
        TicketMessageRequest $request,
        Ticket $ticket,
        AddTicketMessage $addMessage,
    ): RedirectResponse {
        $addMessage->handle(
            $ticket,
            $request->user(),
            $request->messageType(),
            $request->validated('body'),
            $request->file('attachments', []),
        );

        return back();
    }
}
