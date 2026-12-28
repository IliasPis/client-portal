<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A stored upload. Where it lives on the disk is nobody's business outside
 * the server, so both storage columns are hidden from every response.
 */
#[Fillable(['storage_disk', 'storage_key', 'original_filename', 'mime_type', 'size_bytes', 'uploaded_by_user_id'])]
#[Hidden(['storage_disk', 'storage_key'])]
class File extends Model
{
    /** @return HasOne<TicketAttachment, $this> */
    public function ticketAttachment(): HasOne
    {
        return $this->hasOne(TicketAttachment::class);
    }

    /**
     * With trashed: a document removed only on the staff side is still
     * listed for the client and must still open.
     *
     * @return HasOne<Document, $this>
     */
    public function document(): HasOne
    {
        return $this->hasOne(Document::class)->withTrashed();
    }

    /** @return HasOne<Invoice, $this> */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'pdf_file_id')->withTrashed();
    }
}
