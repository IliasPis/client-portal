<?php

use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\DocumentController;
use App\Http\Controllers\Client\InvoiceController;
use App\Http\Controllers\Client\NoteController;
use App\Http\Controllers\Client\ReminderController;
use App\Http\Controllers\Client\ServiceController;
use App\Http\Controllers\Client\TaskController;
use App\Http\Controllers\Client\TicketController;
use App\Http\Controllers\Client\WebsiteController;
use App\Http\Controllers\TicketMessageController;
use Illuminate\Support\Facades\Route;

// withTrashed(): a record the team removed from its own lists still opens for
// the client.
Route::middleware(['auth', 'verified', 'side.client'])
    ->prefix('portal')
    ->name('client.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::resource('websites', WebsiteController::class)->only(['index', 'show'])->withTrashed(['show']);
        Route::resource('services', ServiceController::class)->only(['index']);

        Route::resource('requests', TicketController::class)
            ->parameters(['requests' => 'ticket'])
            ->only(['index', 'create', 'store', 'show'])
            ->withTrashed(['show']);
        Route::post('/requests/{ticket}/messages', TicketMessageController::class)
            ->withTrashed()
            ->name('requests.messages.store');

        Route::resource('tasks', TaskController::class)->only(['index']);
        Route::resource('notes', NoteController::class)->only(['index', 'store']);
        Route::resource('reminders', ReminderController::class)->only(['index', 'store', 'update']);
        Route::resource('documents', DocumentController::class)->only(['index']);
        Route::resource('invoices', InvoiceController::class)->only(['index']);
    });
