<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\EventTask;
use App\Support\Personalization\ClientHome;
use App\Support\Planning\Checklist;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChecklistController extends Controller
{
    public function index(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());
        $tasks = collect();

        if ($event) {
            $tasks = Checklist::tasks($event);
        }

        return Inertia::render('Client/Planning/Checklist', [
            'hasEvent' => $event !== null,
            'tasks' => $tasks,
            'plan' => $event ? ClientHome::plan($request->user(), $event)->values() : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'due_date' => ['nullable', 'date'],
        ], ['title.required' => 'Scrie ce ai de făcut.']);

        $event = PlanningEvent::require($request->user());
        abort_if($event->tasks()->count() >= 200, 422, 'Lista este plină.');

        $event->tasks()->create($data);

        return back();
    }

    public function update(Request $request, EventTask $task): RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $done = $request->validate(['done' => ['required', 'boolean']])['done'];

        $task->update(['done_at' => $done ? now() : null]);

        return back();
    }

    public function destroy(Request $request, EventTask $task): RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $task->delete();

        return back();
    }

    private function authorizeTask(Request $request, EventTask $task): void
    {
        abort_unless($task->client_event_id === PlanningEvent::require($request->user())->id, 403);
    }
}
