<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DocumentRequest;
use App\Models\Client;
use App\Models\Document;
use App\Models\Website;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function __construct(
        private readonly FileUploadService $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Document::class);

        $documents = Document::query()
            ->with(['client:id,company_name', 'website:id,domain', 'file', 'uploadedBy:id,name'])
            ->when($request->query('client_id'), fn ($query, $clientId) => $query->where('client_id', (int) $clientId))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Documents/Index', [
            'documents' => $documents,
            'filters' => $request->only(['client_id']),
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
            'websites' => Website::query()->orderBy('domain')->get(['id', 'client_id', 'domain']),
        ]);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $file = $this->files->store($request->file('file'), $request->user(), 'documents');

            $document = Document::create([
                ...$request->safe()->except('file'),
                'file_id' => $file->id,
                'uploaded_by_user_id' => $request->user()->id,
            ]);

            if (! $document->visible_to_client) {
                return;
            }

            $params = ['name' => $document->description ?: $file->original_filename];

            $this->activity->record(
                $document->client_id,
                'document.shared',
                $params,
                $document,
                $document->website_id,
            );
            $this->notifications->notifyClient(
                $document->client_id,
                'document.shared',
                $params,
                route('client.documents.index', absolute: false),
            );
        });

        return back();
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        if ($request->boolean('also_for_client')) {
            DB::transaction(function () use ($document): void {
                $file = $document->file;
                $document->forceDelete();
                $this->files->delete($file);
            });
        } else {
            $document->delete();
        }

        return back();
    }
}
