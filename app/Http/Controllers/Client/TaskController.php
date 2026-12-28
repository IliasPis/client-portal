<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        return Inertia::render('Client/Tasks/Index', [
            'tasks' => TaskResource::collection(
                Task::withTrashed()
                    ->visibleTo($request->user())
                    ->with('website')
                    ->latest()
                    ->latest('id')
                    ->get(),
            ),
        ]);
    }
}
