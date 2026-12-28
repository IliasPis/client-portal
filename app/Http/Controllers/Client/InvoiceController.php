<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        return Inertia::render('Client/Invoices/Index', [
            'invoices' => InvoiceResource::collection(
                Invoice::withTrashed()
                    ->visibleTo($request->user())
                    ->with(['website', 'pdfFile'])
                    ->latest('issue_date')
                    ->latest('id')
                    ->get(),
            ),
        ]);
    }
}
