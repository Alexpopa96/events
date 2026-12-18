<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PlusOrder;
use App\Models\User;
use App\Notifications\NewPlusOrder;
use App\Support\Billing;
use App\Support\InvoiceSettings;
use App\Support\Planning\PlanningEvent;
use App\Support\Planning\PlusSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    public function index(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());
        $order = $event?->plusOrders()->latest('id')->first();

        return Inertia::render('Client/Planning/Plus', [
            'hasEvent' => $event !== null,
            'active' => (bool) $event?->hasPlus(),
            'price' => PlusSettings::all()['price'],
            'order' => $order ? $order->summary() + ['status' => $order->status, 'note' => $order->note] : null,
            'bank' => collect(InvoiceSettings::all())->only(['name', 'bank', 'iban']),
            'hasInvoice' => $this->invoices($request->user())->exists(),
        ]);
    }

    /**
     * Paid by bank transfer and confirmed by staff, like the provider plans. Only in development
     * (BILLING_MODE=simulated) does it unlock at once.
     */
    public function buy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $event = PlanningEvent::require($user);

        if ($event->hasPlus()) {
            return back();
        }

        $order = DB::transaction(function () use ($event, $user) {
            $event->newQuery()->whereKey($event->id)->lockForUpdate()->first();

            // Asking again keeps the reference already quoted in the transfer.
            return $event->plusOrders()->pending()->first() ?? $event->plusOrders()->create([
                'user_id' => $user->id,
                'amount' => PlusSettings::all()['price'],
                'currency' => 'RON',
                'status' => PlusOrder::PENDING,
            ]);
        });

        if (Billing::isSimulated()) {
            $order->confirm();

            return back()->with('success', ['message' => 'Plată reușită. Eveniment Plus este activ.']);
        }

        if ($order->wasRecentlyCreated) {
            User::role('admin')->get()->each->notify(new NewPlusOrder($order->load('user')));
        }

        return back()->with('success', ['message' => 'Comanda a fost trimisă. Pachetul pornește după ce confirmăm transferul.']);
    }

    public function cancel(Request $request): RedirectResponse
    {
        PlanningEvent::require($request->user())->plusOrders()->pending()->update(['status' => PlusOrder::CANCELED, 'decided_at' => now()]);

        return back();
    }

    /** Only whoever paid sees the invoice. */
    public function invoice(Request $request): View
    {
        return view('invoices.show', ['invoice' => $this->invoices($request->user())->latest('id')->firstOrFail()]);
    }

    private function invoices(User $user)
    {
        return Invoice::where('user_id', $user->id)->where('description', 'like', 'Pachet Eveniment Plus%');
    }
}
