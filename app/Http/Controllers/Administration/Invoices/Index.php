<?php

namespace App\Http\Controllers\Administration\Invoices;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $status = $request->string('status', 'all')->toString();
        $search = $request->string('search')->toString();

        // The search applies to the list and to the counts on the status tabs.
        $filtered = fn (): Builder => Invoice::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('number', 'like', "%{$search}%")
                ->orWhere('parties->client->name', 'like', "%{$search}%")
                ->orWhereHas('providerProfile', fn ($query) => $query
                    ->where(fn ($query) => $query->where('company_name', 'like', "%{$search}%")->orWhere('cui', 'like', "%{$search}%")))));

        $invoices = $filtered()
            ->with(['providerProfile:id,company_name,cui'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest('issued_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'amount' => (float) $invoice->amount,
                'currency' => $invoice->currency,
                'status' => $invoice->status,
                'issued_at' => $invoice->issued_at?->format('d.m.Y'),
                'plan_name' => $invoice->plan_name ?? $invoice->description,
                // A client's invoice has no provider; it shows the name it was issued to.
                'provider' => $invoice->providerProfile?->only(['id', 'company_name', 'cui'])
                    ?? ['id' => null, 'company_name' => $invoice->parties['client']['name'] ?? '—', 'cui' => null],
            ]);

        $counts = $filtered()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $paid = fn (): Builder => Invoice::query()->where('status', 'paid');

        return Inertia::render('Administration/Invoices/Index', [
            'invoices' => $invoices,
            'filters' => ['status' => $status, 'search' => $search],
            'counts' => [...$counts, 'all' => $counts->sum()],
            // Platform-wide figures, independent of the filters.
            'stats' => [
                'total' => (float) $paid()->sum('amount'),
                'month' => (float) $paid()->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'paid' => $paid()->count(),
            ],
        ]);
    }
}
