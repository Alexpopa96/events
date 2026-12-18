<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\PaymentCard;
use App\Support\Billing;
use App\Support\RecurringBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The saved card, available only while payments are simulated: no real card data is ever accepted. */
class CardController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Billing::isSimulated(), 404);

        $choice = $request->validate(['card' => ['required', Rule::in(array_keys(PaymentCard::TEST_CARDS))]])['card'];
        $card = PaymentCard::TEST_CARDS[$choice];

        $request->user()->providerProfile->paymentCard()->updateOrCreate([], [
            'token' => "test_{$choice}",
            'brand' => $card['brand'],
            'last4' => $card['last4'],
            'exp_month' => 12,
            'exp_year' => now()->year + 3,
        ]);

        return back()->with('success', ['message' => 'Cardul a fost salvat.']);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Billing::isSimulated(), 404);

        $data = $request->validate(['auto_renew' => ['required', 'boolean']]);
        $request->user()->providerProfile->paymentCard()->firstOrFail()->update($data);

        return back()->with('success', ['message' => $data['auto_renew'] ? 'Reînnoirea automată este pornită.' : 'Reînnoirea automată este oprită.']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless(Billing::isSimulated(), 404);

        $request->user()->providerProfile->paymentCard()->delete();

        return back()->with('success', ['message' => 'Cardul a fost șters.']);
    }

    /** Runs the renewal at once, to see it without waiting for the end of the period. */
    public function renew(Request $request): RedirectResponse
    {
        abort_unless(Billing::isSimulated(), 404);

        $subscription = $request->user()->providerProfile->currentSubscription;

        return match ($subscription ? RecurringBilling::renew($subscription) : null) {
            RecurringBilling::RENEWED => back()->with('success', ['message' => 'Plată simulată reușită. Abonamentul a fost prelungit și factura emisă.']),
            RecurringBilling::DECLINED => back()->withErrors(['card' => 'Cardul a fost refuzat. Alege alt card.']),
            default => back()->withErrors(['card' => 'Nu e nimic de reînnoit: ai nevoie de un plan plătit și de reînnoirea automată pornită.']),
        };
    }
}
