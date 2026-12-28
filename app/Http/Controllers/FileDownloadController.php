<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\TicketMessageType;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    /**
     * The only way a stored file leaves the server. Every request asks the
     * policy of the record the file belongs to, so a link that was passed on
     * is worth nothing to somebody without access.
     */
    public function __invoke(Request $request, File $file): StreamedResponse
    {
        $file->load(['ticketAttachment.ticketMessage.ticket', 'document', 'invoice']);

        if ($message = $file->ticketAttachment?->ticketMessage) {
            $this->authorize('view', $message->ticket);

            abort_if(
                $message->message_type === TicketMessageType::InternalNote
                    && $request->user()->cannot(Permission::ReadInternalMessages),
                403,
            );
        } else {
            $record = $file->document ?? $file->invoice;

            // A file that belongs to nothing belongs to nobody.
            abort_if($record === null, 404);

            $this->authorize('view', $record);
        }

        return Storage::disk($file->storage_disk)->download($file->storage_key, $file->original_filename);
    }
}
