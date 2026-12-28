<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'client_id', 'website_id', 'service_id', 'invoice_number', 'issue_date', 'due_date', 'subtotal',
    'vat_amount', 'total', 'currency', 'status', 'pdf_file_id',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToClient, BelongsToWebsite, HasFactory, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'currency' => 'EUR',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'status' => InvoiceStatus::class,
        ];
    }

    /** @return BelongsTo<File, $this> */
    public function pdfFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'pdf_file_id');
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)
            ->where('status', '!=', InvoiceStatus::Draft)
            ->when(
                ! $contact->hasContactRight(ContactRight::ViewInvoices),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            );
    }
}
