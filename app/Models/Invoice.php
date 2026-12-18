<?php

namespace App\Models;

use App\Support\InvoiceSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    protected $fillable = [
        'provider_profile_id',
        'user_id',
        'provider_subscription_id',
        'number',
        'amount',
        'plan_name',
        'description',
        'period_start',
        'period_end',
        'vat_rate',
        'currency',
        'status',
        'stripe_invoice_id',
        'pdf_url',
        'issued_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'parties' => 'array',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Kept on the invoice, so later changes of the settings or profile leave issued invoices as they were.
        static::creating(function (Invoice $invoice) {
            $invoice->vat_rate ??= InvoiceSettings::all()['vat_rate'];
            $invoice->parties ??= $invoice->currentParties();

            if ($subscription = $invoice->subscription) {
                $invoice->plan_name ??= $subscription->plan?->name;
                $invoice->period_start ??= $subscription->starts_at;
                $invoice->period_end ??= $subscription->ends_at;
            }
        });
    }

    /** The issuer and the billed provider as they are now, in the shape stored in `parties`. */
    public function currentParties(): array
    {
        $client = $this->providerProfile;

        return [
            'seller' => collect(InvoiceSettings::all())
                ->only(['name', 'cui', 'reg_com', 'address', 'email', 'phone', 'bank', 'iban', 'footer_note'])
                ->all(),
            'client' => [
                'name' => $client->company_name,
                'cui' => $client->cui,
                'reg_com' => $client->reg_com,
                'address' => implode(', ', array_filter([$client->address, $client->locality?->name, $client->county?->name])),
                'email' => $client->email,
                'phone' => $client->phone,
            ],
        ];
    }

    /** VAT contained in the total; the amount paid is VAT inclusive. */
    public function vatAmount(): float
    {
        $rate = (float) $this->vat_rate;

        return round((float) $this->amount * $rate / (100 + $rate), 2);
    }

    public function netAmount(): float
    {
        return round((float) $this->amount - $this->vatAmount(), 2);
    }

    /**
     * Issues the invoice for a subscription that was just paid. Free plans are not invoiced, and a
     * subscription period is invoiced only once.
     */
    public static function issueFor(ProviderSubscription $subscription): ?self
    {
        $plan = $subscription->plan;

        if ($plan->isFree()) {
            return null;
        }

        return DB::transaction(fn () => $subscription->invoices()->first() ?? self::create([
            'provider_profile_id' => $subscription->provider_profile_id,
            'provider_subscription_id' => $subscription->id,
            'number' => self::nextNumber(),
            'amount' => $plan->priceFor($subscription->billing_period ?? 'monthly'),
            'currency' => $plan->currency,
            'status' => 'paid',
            'issued_at' => now(),
            'paid_at' => now(),
        ]), 3);
    }

    /** Issues the invoice for a paid promoted day, once per promotion. */
    public static function issueForPromotion(DatePromotion $promotion): self
    {
        return DB::transaction(function () use ($promotion) {
            $description = 'Promovare dată liberă '.$promotion->date->format('d.m.Y').' ('.$promotion->reference.')';

            return self::where('description', $description)->first() ?? self::create([
                'provider_profile_id' => $promotion->provider_profile_id,
                'number' => self::nextNumber(),
                'amount' => $promotion->amount,
                'currency' => $promotion->currency,
                'description' => $description,
                'status' => 'paid',
                'issued_at' => now(),
                'paid_at' => now(),
            ]);
        }, 3);
    }

    /** Issues the invoice for a client's paid event package, once per order. */
    public static function issueForPlus(PlusOrder $order): self
    {
        return self::issueForClient($order->user, "Pachet Eveniment Plus ({$order->reference})", $order->amount, $order->currency);
    }

    /** Issues the invoice for a paid invitation design, once per order. */
    public static function issueForInvitation(InvitationOrder $order): self
    {
        return self::issueForClient($order->user, "Invitație digitală „{$order->design->name}” ({$order->reference})", $order->amount, $order->currency);
    }

    /** A client has no company profile: the invoice carries the account's own details. */
    private static function issueForClient(User $user, string $description, mixed $amount, string $currency): self
    {
        return DB::transaction(function () use ($user, $description, $amount, $currency) {

            if ($existing = self::where('description', $description)->first()) {
                return $existing;
            }

            $invoice = new self([
                'user_id' => $user->id,
                'number' => self::nextNumber(),
                'amount' => $amount,
                'currency' => $currency,
                'description' => $description,
                'status' => 'paid',
                'issued_at' => now(),
                'paid_at' => now(),
            ]);

            $invoice->parties = [
                'seller' => collect(InvoiceSettings::all())
                    ->only(['name', 'cui', 'reg_com', 'address', 'email', 'phone', 'bank', 'iban', 'footer_note'])
                    ->all(),
                'client' => ['name' => $user->name, 'cui' => null, 'reg_com' => null, 'address' => null, 'email' => $user->email, 'phone' => $user->phone],
            ];
            $invoice->save();

            return $invoice;
        }, 3);
    }

    /** <series>-<year>-<sequence>, restarting each year. Call inside a transaction, so the last number stays locked. */
    private static function nextNumber(): string
    {
        $prefix = InvoiceSettings::all()['series'].'-'.now()->year.'-';

        $last = self::where('number', 'like', "{$prefix}%")
            ->orderByRaw('length(number) desc')
            ->orderByDesc('number')
            ->lockForUpdate()
            ->value('number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ProviderSubscription::class, 'provider_subscription_id');
    }
}
