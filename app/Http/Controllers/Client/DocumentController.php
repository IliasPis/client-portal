<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\DocumentResource;
use App\Models\Document;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Document::class);

        return Inertia::render('Client/Documents/Index', [
            'documents' => DocumentResource::collection(
                Document::withTrashed()
                    ->visibleTo($request->user())
                    ->with(['website', 'file'])
                    ->latest()
                    ->latest('id')
                    ->get(),
            ),
        ]);
    }
}
