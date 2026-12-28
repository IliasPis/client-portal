<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvoiceRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\ActivityLogger;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly FileUploadService $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->with(['client:id,company_name', 'website:id,domain', 'pdfFile'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('search'), fn ($query, $search) => $query
                ->whereLike('invoice_number', "%{$search}%"))
            ->latest('issue_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['status', 'search']),
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $invoice = Invoice::create([
                ...$request->safe()->except('pdf'),
                'pdf_file_id' => $this->storedPdf($request),
            ]);

            $this->audit->record(
                'invoice.created',
                $invoice,
                $invoice->invoice_number,
                new: ['total' => $invoice->total, 'status' => $invoice->status->value],
            );

            // The client learns about an invoice when it stops being a draft.
            if (! $invoice->isDraft()) {
                $this->announce($invoice, 'invoice.issued');
            }
        });

        return back();
    }

    public function update(InvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $invoice): void {
            $wasDraft = $invoice->isDraft();
            $previousPdf = $invoice->pdfFile;

            $invoice->fill($request->safe()->except('pdf'));

            if ($request->hasFile('pdf')) {
                $invoice->pdf_file_id = $this->storedPdf($request);
            }

            $invoice->save();

            if ($invoice->wasChanged('pdf_file_id')) {
                $this->files->delete($previousPdf);
            }

            $this->audit->recordChanges(
                'invoice.changed',
                $invoice,
                $invoice->invoice_number,
                ['client_id', 'invoice_number', 'subtotal', 'vat_amount', 'total', 'status', 'pdf_file_id'],
            );

            if (! $invoice->wasChanged('status') || $invoice->isDraft()) {
                return;
            }

            match (true) {
                $wasDraft => $this->announce($invoice, 'invoice.issued'),
                $invoice->status === InvoiceStatus::Paid => $this->announce($invoice, 'invoice.paid'),
                $invoice->status === InvoiceStatus::Overdue => $this->announce($invoice, 'invoice.overdue'),
                default => null,
            };
        });

        return back();
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        DB::transaction(function () use ($request, $invoice): void {
            $forClient = $request->boolean('also_for_client');

            if ($forClient) {
                $pdf = $invoice->pdfFile;
                $invoice->forceDelete();
                $this->files->delete($pdf);
            } else {
                $invoice->delete();
            }

            $this->audit->record(
                $forClient ? 'invoice.deleted' : 'invoice.removed',
                $invoice,
                $invoice->invoice_number,
                previous: ['total' => $invoice->total, 'status' => $invoice->status->value],
            );
        });

        return back();
    }

    private function storedPdf(InvoiceRequest $request): ?int
    {
        return $request->hasFile('pdf')
            ? $this->files->store($request->file('pdf'), $request->user(), 'invoices')->id
            : null;
    }

    private function announce(Invoice $invoice, string $event): void
    {
        $params = [
            'number' => $invoice->invoice_number,
            'amount' => $invoice->total,
            'currency' => $invoice->currency,
        ];

        $this->activity->record($invoice->client_id, $event, $params, $invoice, $invoice->website_id);
        $this->notifications->notifyClient(
            $invoice->client_id,
            $event,
            $params,
            route('client.invoices.index', absolute: false),
        );
    }
}
