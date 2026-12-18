<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\EventExpense;
use App\Models\QuoteRequest;
use App\Support\Planning\Budget;
use App\Support\Planning\ExpenseCategories;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());

        if (! $event) {
            return Inertia::render('Client/Planning/Budget', ['hasEvent' => false]);
        }

        $requests = QuoteRequest::where('client_event_id', $event->id)
            ->whereIn('user_id', $event->participantIds())
            ->whereHas('offers')
            ->with('category:id,name')
            ->withCount('offers')
            ->latest()
            ->get()
            ->map(fn (QuoteRequest $quoteRequest) => [
                'id' => $quoteRequest->id,
                'title' => $quoteRequest->title ?: $quoteRequest->category->name,
                'category' => $quoteRequest->category->name,
                'offers_count' => $quoteRequest->offers_count,
            ]);

        return Inertia::render('Client/Planning/Budget', [
            'hasEvent' => true,
            ...Budget::for($event),
            'requests' => $requests,
        ]);
    }

    public function total(Request $request): RedirectResponse
    {
        $data = $request->validate(['total' => ['nullable', 'integer', 'min:0', 'max:100000000']]);

        PlanningEvent::require($request->user())->update(['budget_total' => $data['total'] ?? null]);

        return back();
    }

    public function store(Request $request): RedirectResponse
    {
        $event = PlanningEvent::require($request->user());
        abort_if($event->expenses()->count() >= 200, 422, 'Prea multe cheltuieli.');

        $event->expenses()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, EventExpense $expense): RedirectResponse
    {
        $this->authorizeExpense($request, $expense);
        $expense->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, EventExpense $expense): RedirectResponse
    {
        $this->authorizeExpense($request, $expense);
        $expense->delete();

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'lte:amount'],
            'category' => ['nullable', 'string', Rule::in(ExpenseCategories::keys())],
            'vendor' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'title.required' => 'Scrie pentru ce e cheltuiala.',
            'amount.required' => 'Completează suma.',
            'paid_amount.lte' => 'Suma plătită nu poate depăși totalul.',
        ]);

        return ['paid_amount' => (int) ($data['paid_amount'] ?? 0)] + $data;
    }

    private function authorizeExpense(Request $request, EventExpense $expense): void
    {
        abort_unless($expense->client_event_id === PlanningEvent::require($request->user())->id, 403);
    }
}
