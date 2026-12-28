<?php

namespace App\Providers;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Resources feed Inertia props here and not a public API, so the
        // {"data": ...} envelope would only add a layer to every prop type.
        JsonResource::withoutWrapping();

        // Titles and names typed by users appear in emails. Without this a
        // request called "[Sign in](https://example.com)" would arrive as a
        // working link.
        Markdown::withSecuredEncoding();

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(12)->uncompromised()
            : Password::min(8));

        // Lazy loading, silently dropped attributes and missing columns fail
        // loudly while developing and testing.
        Model::shouldBeStrict(! $this->app->isProduction());

        // PostgreSQL refuses to compare a number with "abc". With the pattern
        // such an address is a page that does not exist and not an error.
        Route::patterns(array_fill_keys([
            'client', 'contact', 'document', 'file', 'invoice', 'reminder', 'service', 'serviceType', 'tag',
            'task', 'ticket', 'ticketCategory', 'website',
        ], '[0-9]{1,18}'));

        // Short names in the database instead of class names, so a renamed
        // class does not orphan old rows and no class name reaches a browser.
        Relation::enforceMorphMap([
            'client' => Models\Client::class,
            'contact' => Models\ClientContact::class,
            'document' => Models\Document::class,
            'invoice' => Models\Invoice::class,
            'maintenance_log' => Models\MaintenanceLog::class,
            'note' => Models\Note::class,
            'reminder' => Models\Reminder::class,
            'service' => Models\Service::class,
            'task' => Models\Task::class,
            'ticket' => Models\Ticket::class,
            'user' => Models\User::class,
            'website' => Models\Website::class,
        ]);
    }
}
